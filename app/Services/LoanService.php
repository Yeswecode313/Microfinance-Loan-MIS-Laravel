<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\LoanSchedule;
use App\Models\Member;
use App\Models\User;
use App\Support\BranchScope;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Loan lifecycle: applied -> approved -> disbursed (active) ->
 * (arrears) -> closed, or written off by an admin.
 *
 * The interest rate, interest method and term are frozen (snapshotted)
 * on the loan at approval; schedule generation always uses those
 * frozen values, so editing a product never rewrites an existing loan.
 */
class LoanService
{
    public function __construct(
        protected ScheduleService $schedules,
        protected LedgerService $ledger,
        protected AuditService $audit,
    ) {
    }

    /**
     * Record a new loan application. Amount and term are validated
     * against the product's limits. The product's rate and method are
     * copied as provisional values; approval re-freezes them from the
     * product, so a product edit between application and approval is
     * honoured.
     *
     * A branch-restricted user may only apply for members of their
     * own branch; a foreign member is rejected even when the HTTP
     * layer's FormRequest is bypassed (service calls, tests).
     */
    public function apply(array $data, User $user): Loan
    {
        return DB::transaction(function () use ($data, $user) {
            $member = Member::find($data['member_id'] ?? null);

            if ($member === null) {
                throw ValidationException::withMessages([
                    'member_id' => 'The selected member does not exist.',
                ]);
            }

            $restrictedId = BranchScope::restrictedBranchId($user);

            if ($restrictedId !== null && (int) ($member->centre?->branch_id ?? 0) !== $restrictedId) {
                throw ValidationException::withMessages([
                    'member_id' => 'The selected member is not in your branch.',
                ]);
            }

            $product = LoanProduct::find($data['product_id'] ?? null);

            if ($product === null) {
                throw ValidationException::withMessages([
                    'product_id' => 'The selected loan product does not exist.',
                ]);
            }

            if (! $product->active) {
                throw ValidationException::withMessages([
                    'product_id' => 'The selected loan product is not active.',
                ]);
            }

            $principal = (string) ($data['principal'] ?? '0');

            if (bccomp($principal, (string) $product->min_amount, 2) < 0
                || bccomp($principal, (string) $product->max_amount, 2) > 0) {
                throw ValidationException::withMessages([
                    'principal' => 'Principal must be between '.(string) $product->min_amount
                        .' and '.(string) $product->max_amount.' for this product.',
                ]);
            }

            $term = (int) ($data['term_months'] ?? 0);

            if ($term < (int) $product->min_term_months || $term > (int) $product->max_term_months) {
                throw ValidationException::withMessages([
                    'term_months' => 'Term must be between '.(int) $product->min_term_months
                        .' and '.(int) $product->max_term_months.' months for this product.',
                ]);
            }

            $loan = new Loan([
                'member_id' => $member->id,
                'product_id' => $product->id,
                'loan_no' => $this->nextLoanNo(),
                'principal' => $principal,
                'interest_rate' => (string) $product->interest_rate,
                'interest_method' => $product->interest_method,
                'term_months' => $term,
                'application_date' => $data['application_date'] ?? Carbon::today()->toDateString(),
                'status' => 'applied',
                'outstanding_principal' => '0.00',
                'outstanding_interest' => '0.00',
            ]);
            $loan->save();

            $this->audit->log($user, 'loan.applied', $loan, null, $loan->fresh()->toArray());

            return $loan;
        });
    }

    /**
     * Approve an applied loan. Only from `applied`. Freezes the rate
     * and method from the product at this moment; the term stays as
     * applied (the product defines a term range, not a single term).
     */
    public function approve(Loan $loan, User $user): Loan
    {
        if ($loan->status !== 'applied') {
            throw new DomainException('Only an applied loan can be approved.');
        }

        $product = $loan->product;

        if ($product === null) {
            throw new DomainException("Loan {$loan->loan_no} has no loan product.");
        }

        if (! $product->active) {
            throw ValidationException::withMessages([
                'product_id' => 'The loan product is no longer active.',
            ]);
        }

        return DB::transaction(function () use ($loan, $product, $user) {
            $old = $loan->toArray();

            $loan->interest_rate = (string) $product->interest_rate;
            $loan->interest_method = $product->interest_method;
            $loan->status = 'approved';
            $loan->approved_by = $user->id;
            $loan->approved_at = Carbon::now();
            $loan->save();

            $this->audit->log($user, 'loan.approved', $loan, $old, $loan->fresh()->toArray());

            return $loan->fresh();
        });
    }

    /**
     * Disburse an approved loan, in ONE transaction: generate and
     * insert the schedule, set status `active` with today's
     * disbursement date, set outstanding principal + interest, post
     * the ledger, audit.
     *
     * Two ledger entries: principal (Dr 1101 Loans Receivable /
     * Cr 1001 Cash) and interest accrued in full at disbursement
     * (Dr 1102 Interest Receivable / Cr 4001 Interest Income), so the
     * interest receivable always equals the loans' outstanding
     * interest. Interest is recognised at disbursement and collected
     * through repayments; see docs/product-rules.md.
     */
    public function disburse(Loan $loan, User $user): Loan
    {
        if ($loan->status !== 'approved') {
            throw new DomainException('Only an approved loan can be disbursed.');
        }

        return DB::transaction(function () use ($loan, $user) {
            $old = $loan->toArray();

            $loan->disbursement_date = Carbon::today()->toDateString();

            $rows = $this->schedules->generate($loan);
            $totalInterest = '0.00';

            foreach ($rows as $row) {
                LoanSchedule::create([
                    'loan_id' => $loan->id,
                    'installment_no' => $row['installment_no'],
                    'due_date' => $row['due_date'],
                    'principal_due' => $row['principal_due'],
                    'interest_due' => $row['interest_due'],
                    'total_due' => $row['total_due'],
                    'paid_amount' => '0.00',
                    'status' => 'pending',
                ]);
                $totalInterest = bcadd($totalInterest, $row['interest_due'], 2);
            }

            $loan->status = 'active';
            $loan->outstanding_principal = (string) $loan->principal;
            $loan->outstanding_interest = $totalInterest;
            $loan->disbursed_by = $user->id;
            $loan->save();

            $this->ledger->post(
                'DISB-'.$loan->loan_no,
                Carbon::today()->toDateString(),
                '1101',
                '1001',
                (string) $loan->principal,
                'Loan disbursement '.$loan->loan_no,
                ['loan_id' => $loan->id],
            );

            if (bccomp($totalInterest, '0', 2) > 0) {
                $this->ledger->post(
                    'DISB-INT-'.$loan->loan_no,
                    Carbon::today()->toDateString(),
                    '1102',
                    '4001',
                    $totalInterest,
                    'Interest accrued on loan '.$loan->loan_no,
                    ['loan_id' => $loan->id],
                );
            }

            $this->audit->log($user, 'loan.disbursed', $loan, $old, $loan->fresh()->toArray());

            return $loan->fresh();
        });
    }

    /**
     * Automatic arrears maintenance — arrears are never set by hand.
     * Instalments past their due date and not fully paid become
     * `overdue`; loans with any overdue instalment become `arrears`
     * (from `active` only); arrears loans with no overdue instalment
     * left return to `active`; loans with zero outstanding principal
     * and interest become `closed` with closed_at set.
     */
    public function refreshArrears(): void
    {
        $today = Carbon::today()->toDateString();

        LoanSchedule::query()
            ->whereDate('due_date', '<', $today)
            ->whereIn('status', ['pending', 'partial'])
            ->whereRaw('paid_amount < total_due')
            ->update(['status' => 'overdue']);

        $overdueLoanIds = LoanSchedule::query()
            ->where('status', 'overdue')
            ->distinct()
            ->pluck('loan_id');

        Loan::query()
            ->whereIn('id', $overdueLoanIds)
            ->where('status', 'active')
            ->update(['status' => 'arrears']);

        $arrearsLoanIds = Loan::query()
            ->where('status', 'arrears')
            ->pluck('id');

        $stillOverdueLoanIds = LoanSchedule::query()
            ->where('status', 'overdue')
            ->whereIn('loan_id', $arrearsLoanIds)
            ->distinct()
            ->pluck('loan_id');

        Loan::query()
            ->whereIn('id', $arrearsLoanIds->diff($stillOverdueLoanIds))
            ->update(['status' => 'active']);

        Loan::query()
            ->whereIn('status', ['active', 'arrears'])
            ->where('outstanding_principal', '<=', 0)
            ->where('outstanding_interest', '<=', 0)
            ->update(['status' => 'closed', 'closed_at' => Carbon::now()]);
    }

    /**
     * Write off a loan. Admin only. Posts Dr 5001 Write-off Expense,
     * split across the two receivables — outstanding principal against
     * 1101 Loans Receivable and outstanding interest against 1102
     * Interest Receivable — zeroes the outstanding balances and
     * records the reason in the audit log. Written-off loans stay
     * visible in reports.
     */
    public function writeOff(Loan $loan, User $user, string $reason): Loan
    {
        if ($user->role !== 'admin') {
            throw ValidationException::withMessages([
                'user' => 'Only an administrator may write off a loan.',
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'A write-off reason is required.',
            ]);
        }

        if (! in_array($loan->status, ['active', 'arrears'], true)) {
            throw new DomainException('Only an active or arrears loan can be written off.');
        }

        return DB::transaction(function () use ($loan, $user, $reason) {
            $old = $loan->toArray();

            $principalOutstanding = (string) $loan->outstanding_principal;
            $interestOutstanding = (string) $loan->outstanding_interest;

            $loan->status = 'written_off';
            $loan->outstanding_principal = '0.00';
            $loan->outstanding_interest = '0.00';
            $loan->write_off_reason = trim($reason);
            $loan->write_off_by = $user->id;
            $loan->save();

            if (bccomp($principalOutstanding, '0', 2) > 0) {
                $this->ledger->post(
                    'WO-'.$loan->loan_no,
                    Carbon::today()->toDateString(),
                    '5001',
                    '1101',
                    $principalOutstanding,
                    'Loan write-off (principal) '.$loan->loan_no,
                    ['loan_id' => $loan->id],
                );
            }

            if (bccomp($interestOutstanding, '0', 2) > 0) {
                $this->ledger->post(
                    'WO-'.$loan->loan_no,
                    Carbon::today()->toDateString(),
                    '5001',
                    '1102',
                    $interestOutstanding,
                    'Loan write-off (interest) '.$loan->loan_no,
                    ['loan_id' => $loan->id],
                );
            }

            $this->audit->log($user, 'loan.written_off', $loan, $old, $loan->fresh()->toArray());

            return $loan->fresh();
        });
    }

    /**
     * Next loan number, sequential within the transaction (L-000001 …).
     * The contract does not define a loan-number generator; this keeps
     * numbers gapless in normal single-writer use.
     */
    private function nextLoanNo(): string
    {
        $next = ((int) Loan::query()->max('id')) + 1;

        return 'L-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
