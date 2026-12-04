<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds 600 loans through LoanService (apply / approve / disburse /
 * write-off), so ledger postings and audit records stay consistent.
 * Mix (targets): 60 applied, 50 approved, 380 active, 100 in arrears,
 * 10 written off. Actual arrears after refreshArrears() is higher —
 * backdated active loans with unpaid instalments past due are also
 * flagged arrears, and fully repaid loans are closed by the collection
 * seeder — both are correct derived behaviour, not seed errors.
 * disbursement dates are applied afterwards by regenerating the schedule
 * rows through ScheduleService::generate (same frozen terms, so the
 * totals and ledger postings stay unchanged).
 */
class LoanSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@mis.demo')->firstOrFail();
        $members = Member::all();
        $products = LoanProduct::where('active', true)->get();
        $loanService = app(LoanService::class);

        for ($i = 0; $i < 600; $i++) {
            $member = $members->random();
            $product = $products->random();
            $principal = $this->samplePrincipal($product);
            $term = random_int($product->min_term_months, $product->max_term_months);
            $applicationDate = Carbon::now()->subDays(random_int(0, 365))->toDateString();

            $loan = $loanService->apply([
                'member_id' => $member->id,
                'product_id' => $product->id,
                'principal' => $principal,
                'term_months' => $term,
                'application_date' => $applicationDate,
            ], $admin);

            if ($i < 60) {
                continue;
            }

            $loanService->approve($loan, $admin);

            if ($i < 110) {
                continue;
            }

            $loanService->disburse($loan, $admin);

            if ($i < 560) {
                // Active loan, disbursed within the past 10 months.
                $this->backdateDisbursement($loan, Carbon::now()->subMonths(random_int(0, 10)));
            } elseif ($i < 590) {
                // Arrears loan (30 of 600): disbursed 4-11 months ago with instalments
                // left unpaid, so refreshArrears() flags it below. Kept small so
                // the demonstration dataset's PAR>30 stays in a realistic 5-10% band.
                $this->backdateDisbursement($loan, Carbon::now()->subMonths(random_int(4, 11)));
            } else {
                $loanService->writeOff(
                    $loan,
                    $admin,
                    'Unrecoverable after sustained non-payment - demonstration sample record.'
                );
            }
        }

        $loanService->refreshArrears();
    }

    /**
     * Principal within the product limits, rounded to the nearest 500,
     * as a decimal string (bcmath scale 2, never floats).
     */
    private function samplePrincipal(LoanProduct $product): string
    {
        $min = (int) $product->min_amount;
        $max = (int) $product->max_amount;
        $steps = (int) (($max - $min) / 500);
        $amount = $min + (random_int(0, $steps) * 500);

        return number_format($amount, 2, '.', '');
    }

    /**
     * Move a disbursed loan's disbursement date into the past and rebuild
     * its schedule from the loan's frozen rate, method and term via
     * ScheduleService::generate. The ledger entry is untouched: the
     * principal and total interest are unchanged, so the outstanding
     * balances stay consistent.
     */
    private function backdateDisbursement(Loan $loan, Carbon $date): void
    {
        $loan->update(['disbursement_date' => $date->toDateString()]);

        $loan->schedules()->delete();

        $rows = app(ScheduleService::class)->generate($loan->fresh());

        foreach ($rows as $row) {
            $loan->schedules()->create([
                'installment_no' => $row['installment_no'],
                'due_date' => $row['due_date'],
                'principal_due' => $row['principal_due'],
                'interest_due' => $row['interest_due'],
                'total_due' => $row['total_due'],
                'paid_amount' => '0.00',
                'status' => 'pending',
            ]);
        }
    }
}
