<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CollectionSheet;
use App\Models\LedgerEntry;
use App\Models\Loan;
use App\Models\Repayment;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Repayment collection and reversal.
 *
 * A repayment is split interest-first across the oldest unpaid
 * instalments. Schedule rows store only paid_amount, so the interest
 * already settled on a row is inferred as min(paid_amount,
 * interest_due) — valid because allocation is always interest-first.
 */
class RepaymentService
{
    public function __construct(
        protected LedgerService $ledger,
        protected ReceiptService $receipts,
        protected AuditService $audit,
        protected LoanService $loans,
    ) {
    }

    /**
     * Record a repayment on a collection sheet. The sheet must not be
     * posted, the loan must be active or in arrears, and the amount
     * must be greater than zero and no more than the total outstanding.
     * Posts TWO ledger rows sharing one txn_ref (principal part
     * Dr 1001 / Cr 1101; interest part Dr 1001 / Cr 1102). A zero part
     * posts no row.
     */
    public function record(
        CollectionSheet $sheet,
        Loan $loan,
        string $amount,
        string $paymentDate,
        string $collectedBy,
        User $user,
    ): Repayment {
        return DB::transaction(function () use ($sheet, $loan, $amount, $paymentDate, $collectedBy, $user) {
            if ($sheet->status === 'posted') {
                throw ValidationException::withMessages([
                    'collection_sheet_id' => 'Repayments cannot be recorded on a posted collection sheet. Correct it with a reversal instead.',
                ]);
            }

            if (! in_array($loan->status, ['active', 'arrears'], true)) {
                throw new DomainException('Repayments can only be recorded on an active or arrears loan.');
            }

            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Repayment amount must be greater than zero.',
                ]);
            }

            $outstandingTotal = bcadd(
                (string) $loan->outstanding_principal,
                (string) $loan->outstanding_interest,
                2
            );

            if (bccomp($amount, $outstandingTotal, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Repayment amount exceeds the outstanding balance of '.$outstandingTotal.'.',
                ]);
            }

            $branch = $loan->member?->centre?->branch;

            if ($branch === null) {
                throw new DomainException("Loan {$loan->loan_no} is not linked to a branch, so no receipt number can be issued.");
            }

            $receiptNo = $this->receipts->next($branch);

            // Interest-first allocation across the oldest unpaid rows.
            $remaining = $amount;
            $interestPart = '0.00';
            $principalPart = '0.00';

            $schedules = $loan->schedules()
                ->whereRaw('paid_amount < total_due')
                ->orderBy('due_date')
                ->orderBy('installment_no')
                ->lockForUpdate()
                ->get();

            foreach ($schedules as $row) {
                if (bccomp($remaining, '0', 2) <= 0) {
                    break;
                }

                $paid = (string) $row->paid_amount;
                $interestPaid = bccomp($paid, (string) $row->interest_due, 2) >= 0
                    ? (string) $row->interest_due
                    : $paid;
                $interestRemaining = bcsub((string) $row->interest_due, $interestPaid, 2);
                $principalPaid = bcsub($paid, $interestPaid, 2);
                $principalRemaining = bcsub((string) $row->principal_due, $principalPaid, 2);

                $interestAlloc = bccomp($remaining, $interestRemaining, 2) >= 0
                    ? $interestRemaining
                    : $remaining;
                $afterInterest = bcsub($remaining, $interestAlloc, 2);
                $principalAlloc = bccomp($afterInterest, $principalRemaining, 2) >= 0
                    ? $principalRemaining
                    : $afterInterest;

                $applied = bcadd($interestAlloc, $principalAlloc, 2);

                if (bccomp($applied, '0', 2) <= 0) {
                    continue;
                }

                $row->paid_amount = bcadd($paid, $applied, 2);
                $row->status = bccomp((string) $row->paid_amount, (string) $row->total_due, 2) >= 0
                    ? 'paid'
                    : 'partial';
                $row->save();

                $interestPart = bcadd($interestPart, $interestAlloc, 2);
                $principalPart = bcadd($principalPart, $principalAlloc, 2);
                $remaining = bcsub($remaining, $applied, 2);
            }

            if (bccomp($remaining, '0', 2) > 0) {
                throw new DomainException('Repayment could not be fully allocated to the loan schedule.');
            }

            $loan->outstanding_interest = bcsub((string) $loan->outstanding_interest, $interestPart, 2);
            $loan->outstanding_principal = bcsub((string) $loan->outstanding_principal, $principalPart, 2);
            $loan->save();

            $repayment = Repayment::create([
                'loan_id' => $loan->id,
                'collection_sheet_id' => $sheet->id,
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'principal_part' => $principalPart,
                'interest_part' => $interestPart,
                'collected_by' => $collectedBy,
                'receipt_no' => $receiptNo,
            ]);

            $txnRef = 'REP-'.$receiptNo;

            if (bccomp($principalPart, '0', 2) > 0) {
                $this->ledger->post(
                    $txnRef,
                    $paymentDate,
                    '1001',
                    '1101',
                    $principalPart,
                    'Repayment principal '.$loan->loan_no.' receipt '.$receiptNo,
                    ['loan_id' => $loan->id, 'repayment_id' => $repayment->id],
                );
            }

            if (bccomp($interestPart, '0', 2) > 0) {
                $this->ledger->post(
                    $txnRef,
                    $paymentDate,
                    '1001',
                    '1102',
                    $interestPart,
                    'Repayment interest '.$loan->loan_no.' receipt '.$receiptNo,
                    ['loan_id' => $loan->id, 'repayment_id' => $repayment->id],
                );
            }

            $this->audit->log($user, 'repayment.recorded', $repayment, null, $repayment->toArray());
            $this->loans->refreshArrears();

            return $repayment;
        });
    }

    /**
     * Reverse a repayment. Creates a reversal repayment (negative
     * amount, reversal_of_id set), restores the schedule rows and the
     * loan outstanding balances, posts reversing ledger rows, and
     * marks the original repayment reversed_at. Allowed even when the
     * collection sheet is posted — that is the only way to correct a
     * posted sheet.
     */
    public function reverse(Repayment $repayment, User $user, string $reason): Repayment
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'A reversal reason is required.',
            ]);
        }

        if ($repayment->reversed_at !== null) {
            throw new DomainException("Repayment {$repayment->receipt_no} has already been reversed.");
        }

        if ($repayment->reversal_of_id !== null) {
            throw new DomainException('A reversal entry cannot itself be reversed.');
        }

        return DB::transaction(function () use ($repayment, $user, $reason) {
            $loan = $repayment->loan;

            if ($loan->status === 'written_off') {
                throw new DomainException('Repayments on a written-off loan cannot be reversed.');
            }

            $branch = $loan->member?->centre?->branch;

            if ($branch === null) {
                throw new DomainException("Loan {$loan->loan_no} is not linked to a branch, so no receipt number can be issued.");
            }

            $reversal = Repayment::create([
                'loan_id' => $loan->id,
                'collection_sheet_id' => $repayment->collection_sheet_id,
                'payment_date' => Carbon::today()->toDateString(),
                'amount' => bcsub('0', (string) $repayment->amount, 2),
                'principal_part' => bcsub('0', (string) $repayment->principal_part, 2),
                'interest_part' => bcsub('0', (string) $repayment->interest_part, 2),
                'collected_by' => $repayment->collected_by,
                'receipt_no' => $this->receipts->next($branch),
                'reversal_of_id' => $repayment->id,
                'reversal_reason' => trim($reason),
            ]);

            // Unwind the original allocation, newest instalment first,
            // so the same rows the payment settled are restored.
            $remainingRestore = (string) $repayment->amount;

            $rows = $loan->schedules()
                ->where('paid_amount', '>', 0)
                ->orderByDesc('due_date')
                ->orderByDesc('installment_no')
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                if (bccomp($remainingRestore, '0', 2) <= 0) {
                    break;
                }

                $reduce = bccomp((string) $row->paid_amount, $remainingRestore, 2) >= 0
                    ? $remainingRestore
                    : (string) $row->paid_amount;

                $row->paid_amount = bcsub((string) $row->paid_amount, $reduce, 2);
                $row->status = bccomp((string) $row->paid_amount, '0', 2) <= 0
                    ? 'pending'
                    : (bccomp((string) $row->paid_amount, (string) $row->total_due, 2) >= 0
                        ? 'paid'
                        : 'partial');
                $row->save();

                $remainingRestore = bcsub($remainingRestore, $reduce, 2);
            }

            $loan->outstanding_principal = bcadd((string) $loan->outstanding_principal, (string) $repayment->principal_part, 2);
            $loan->outstanding_interest = bcadd((string) $loan->outstanding_interest, (string) $repayment->interest_part, 2);

            if ($loan->status === 'closed') {
                // A reversed payment reopens a loan that had been paid off.
                $loan->status = 'active';
            }

            $loan->save();

            $entries = LedgerEntry::query()
                ->where('repayment_id', $repayment->id)
                ->get();

            foreach ($entries as $entry) {
                // Reversing rows are linked to the reversal repayment
                // at creation time; ledger rows are never updated.
                $this->ledger->reverse($entry, $reason, [
                    'loan_id' => $loan->id,
                    'repayment_id' => $reversal->id,
                ]);
            }

            $repayment->reversed_at = Carbon::now();
            $repayment->reversal_reason = trim($reason);
            $repayment->save();

            $this->audit->log($user, 'repayment.reversed', $repayment, null, $repayment->fresh()->toArray());
            $this->loans->refreshArrears();

            return $reversal;
        });
    }
}
