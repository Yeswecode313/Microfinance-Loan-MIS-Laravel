<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Centre;
use App\Models\CollectionSheet;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use App\Services\RepaymentService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds 12 months of collection sheets with repayments recorded through
 * RepaymentService, so receipts, ledger postings and audit records stay
 * consistent. Each centre gets one sheet per month; instalments due in
 * that month are collected in about 98% of cases, so only a realistic
 * small share of instalments falls into arrears. Past months are posted; the current
 * month stays at final. Loans repaid in full are closed by
 * LoanService::refreshArrears() at the end.
 */
class CollectionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@mis.demo')->firstOrFail();
        $repaymentService = app(RepaymentService::class);
        $loanService = app(LoanService::class);
        $centres = Centre::with('branch')->get();
        $officers = User::where('role', 'field_officer')->get()->keyBy('branch_id');

        for ($monthsAgo = 11; $monthsAgo >= 0; $monthsAgo--) {
            $month = Carbon::now()->subMonths($monthsAgo)->startOfMonth();

            foreach ($centres as $centre) {
                $collectionDate = $month->copy()->addDays(random_int(0, 27));

                if ($collectionDate->isFuture()) {
                    continue;
                }

                $officer = $officers->get($centre->branch_id);
                $collectedBy = $officer !== null ? $officer->name : 'Field Officer';

                $sheet = CollectionSheet::create([
                    'centre_id' => $centre->id,
                    'collection_date' => $collectionDate->toDateString(),
                    'prepared_by' => $collectedBy,
                    'status' => 'draft',
                ]);

                $loans = Loan::whereIn('status', ['active', 'arrears'])
                    ->whereHas('member', function ($query) use ($centre): void {
                        $query->where('centre_id', $centre->id);
                    })
                    ->with('schedules')
                    ->get();

                foreach ($loans as $loan) {
                    $due = $loan->schedules
                        ->whereIn('status', ['pending', 'partial', 'overdue'])
                        ->first(function ($row) use ($month): bool {
                            return Carbon::parse($row->due_date)->isSameMonth($month);
                        });

                    if ($due === null) {
                        continue;
                    }

                    if (random_int(1, 100) > 98) {
                        continue;
                    }

                    $amount = bcsub((string) $due->total_due, (string) $due->paid_amount, 2);

                    if (bccomp($amount, '0.00', 2) <= 0) {
                        continue;
                    }

                    $repaymentService->record(
                        $sheet,
                        $loan->fresh(),
                        $amount,
                        $collectionDate->toDateString(),
                        $collectedBy,
                        $admin
                    );
                }

                $isCurrentMonth = $monthsAgo === 0;

                $sheet->update([
                    'status' => $isCurrentMonth ? 'final' : 'posted',
                    'posted_at' => $isCurrentMonth ? null : Carbon::now(),
                    'posted_by' => $isCurrentMonth ? null : $admin->id,
                ]);
            }
        }

        $loanService->refreshArrears();
    }
}
