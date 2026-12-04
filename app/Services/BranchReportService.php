<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchTarget;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Repayment;
use App\Models\SavingsTransaction;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Branch MIS & head-office reporting. Daily and monthly figures are
 * COMPUTED from loans, repayments, savings transactions and members —
 * never stored twice — so consolidation always agrees with the
 * underlying records.
 *
 * On-time rule (shared with ReportService::otr): every repayment's
 * split across instalments is stored in repayment_allocations, so a
 * repayment counts as on time when every instalment it settled that
 * falls due in the period was paid on or before its own due date.
 */
class BranchReportService
{
    /**
     * One row per branch for a single day: disbursed (count +
     * amount), collected (count + amount), savings deposits and
     * withdrawals, new members, active loans and outstanding.
     */
    public function dailyConsolidation(Carbon $date): array
    {
        $day = $date->toDateString();
        $rows = [];

        foreach (Branch::query()->orderBy('code')->get() as $branch) {
            $rows[] = array_merge(
                ['branch_id' => $branch->id, 'branch' => $branch->name, 'branch_name' => $branch->name, 'branch_code' => $branch->code, 'date' => $day],
                $this->branchMetrics($branch, $day, $day),
            );
        }

        return $rows;
    }

    /**
     * Same figures as dailyConsolidation, for a whole YYYY-MM period
     * for one branch.
     */
    public function monthlyConsolidation(Branch $branch, string $period): array
    {
        [$from, $to] = $this->periodRange($period);

        return array_merge(
            ['branch_id' => $branch->id, 'branch' => $branch->name, 'branch_name' => $branch->name, 'branch_code' => $branch->code, 'period' => $period],
            $this->branchMetrics($branch, $from, $to),
        );
    }

    /**
     * Targets from branch_targets plus actuals plus achievement %
     * per metric (disbursement, collection, new members, savings).
     * The 'metrics' map carries target/actual/achievement per metric
     * (achievement '0.00' when no target was set, so the figure is
     * always a usable percentage string); the flat 'targets',
     * 'actuals' and 'achievement' maps carry the same figures for
     * callers that need them without nesting. The savings actual is
     * savings deposits in the period.
     */
    public function targetVsAchievement(Branch $branch, string $period): array
    {
        $actuals = $this->monthlyConsolidation($branch, $period);
        $target = BranchTarget::query()
            ->where('branch_id', $branch->id)
            ->where('period', $period)
            ->first();

        $metrics = [
            'disbursement' => $this->metric(
                $target?->target_disbursement,
                $actuals['disbursed_amount'],
            ),
            'collection' => $this->metric(
                $target?->target_collection,
                $actuals['collected_amount'],
            ),
            'new_members' => $this->metric(
                $target !== null ? (string) $target->target_new_members : null,
                (string) $actuals['new_members'],
            ),
            'savings' => $this->metric(
                $target?->target_savings,
                $actuals['savings_deposits'],
            ),
        ];

        return [
            'branch_id' => $branch->id,
            'branch' => $branch->name,
            'branch_name' => $branch->name,
            'branch_code' => $branch->code,
            'period' => $period,
            'metrics' => $metrics,
            'targets' => [
                'disbursement' => $metrics['disbursement']['target'],
                'collection' => $metrics['collection']['target'],
                'new_members' => $metrics['new_members']['target'],
                'savings' => $metrics['savings']['target'],
            ],
            'actuals' => [
                'disbursement' => $metrics['disbursement']['actual'],
                'collection' => $metrics['collection']['actual'],
                'new_members' => $metrics['new_members']['actual'],
                'savings' => $metrics['savings']['actual'],
            ],
            'achievement' => [
                'disbursement' => $metrics['disbursement']['achievement'],
                'collection' => $metrics['collection']['achievement'],
                'new_members' => $metrics['new_members']['achievement'],
                'savings' => $metrics['savings']['achievement'],
            ],
        ];
    }

    /**
     * Per collector (collected_by) for a branch and period: sheets
     * handled, repayments count, amount collected, on-time %.
     * On-time % is computed only over repayments whose loan had an
     * instalment due in the period; repayments with no due instalment
     * in the period are excluded from the percentage.
     */
    public function officerPerformance(Branch $branch, string $from, string $to): array
    {
        $repayments = Repayment::query()
            ->whereHas('loan.member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->whereNull('reversed_at')
            ->whereNull('reversal_of_id')
            ->with(['loan.schedules', 'allocations.loanSchedule'])
            ->get()
            ->groupBy('collected_by');

        $rows = [];

        foreach ($repayments as $collectedBy => $group) {
            $sheets = $group->pluck('collection_sheet_id')->filter()->unique()->count();
            $count = $group->count();
            $amount = $group->reduce(
                fn (string $carry, Repayment $repayment): string => bcadd($carry, (string) $repayment->amount, 2),
                '0.00'
            );

            $onTimeBase = 0;
            $onTimeCount = 0;

            foreach ($group as $repayment) {
                // Normalise to Y-m-d strings: due dates may be Carbon
                // instances, and string comparison is only reliable
                // between same-type date strings.
                $paymentDate = $repayment->payment_date instanceof Carbon
                    ? $repayment->payment_date->toDateString()
                    : (string) $repayment->payment_date;

                // Per-instalment rule: the repayment is on time when
                // every instalment it settled that falls due in the
                // period was paid on or before its own due date.
                // Repayments with no settled instalment due in the
                // period are excluded from the percentage.
                $allocations = $repayment->allocations;

                if ($allocations->isEmpty()) {
                    // Legacy fallback: repayments recorded before
                    // allocations were stored — judge against the
                    // latest instalment due date for the loan in the
                    // period, as before.
                    $latestDue = $repayment->loan?->schedules
                        ->map(fn ($schedule) => $schedule->due_date instanceof Carbon
                            ? $schedule->due_date->toDateString()
                            : (string) $schedule->due_date)
                        ->filter(fn (string $dueDate) => $dueDate >= $from && $dueDate <= $to)
                        ->max();

                    if ($latestDue === null) {
                        continue;
                    }

                    $onTimeBase++;

                    if ($paymentDate <= $latestDue) {
                        $onTimeCount++;
                    }

                    continue;
                }

                $inPeriod = $allocations->filter(function ($allocation) use ($from, $to): bool {
                    $dueDate = $allocation->loanSchedule?->due_date instanceof Carbon
                        ? $allocation->loanSchedule->due_date->toDateString()
                        : (string) $allocation->loanSchedule?->due_date;

                    return $dueDate !== '' && $dueDate >= $from && $dueDate <= $to;
                });

                if ($inPeriod->isEmpty()) {
                    continue;
                }

                $onTimeBase++;

                $allOnTime = $inPeriod->every(function ($allocation) use ($paymentDate): bool {
                    $dueDate = $allocation->loanSchedule?->due_date instanceof Carbon
                        ? $allocation->loanSchedule->due_date->toDateString()
                        : (string) $allocation->loanSchedule?->due_date;

                    return $dueDate !== '' && $paymentDate <= $dueDate;
                });

                if ($allOnTime) {
                    $onTimeCount++;
                }
            }

            $rows[] = [
                'collected_by' => (string) $collectedBy,
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'sheets' => $sheets,
                'sheets_handled' => $sheets,
                'repayments' => $count,
                'repayments_count' => $count,
                'amount_collected' => $amount,
                'on_time_percent' => $onTimeBase > 0
                    ? self::round2(bcmul(bcdiv((string) $onTimeCount, (string) $onTimeBase, 6), '100', 6))
                    : '0.00',
                'on_time_pct' => $onTimeBase > 0
                    ? self::round2(bcmul(bcdiv((string) $onTimeCount, (string) $onTimeBase, 6), '100', 6))
                    : '0.00',
            ];
        }

        return $rows;
    }

    /**
     * Totals across all branches for a period, plus one row per
     * branch with the same metrics.
     */
    public function headOfficeSummary(string $from, string $to): array
    {
        $branches = [];
        $totals = [
            'disbursed_count' => 0,
            'disbursed_amount' => '0.00',
            'collected_count' => 0,
            'collected_amount' => '0.00',
            'savings_deposits' => '0.00',
            'savings_withdrawals' => '0.00',
            'new_members' => 0,
            'active_loans' => 0,
            'outstanding' => '0.00',
        ];

        foreach (Branch::query()->orderBy('code')->get() as $branch) {
            $metrics = $this->branchMetrics($branch, $from, $to);

            $branches[] = array_merge(
                ['branch_id' => $branch->id, 'branch' => $branch->name, 'branch_name' => $branch->name, 'branch_code' => $branch->code],
                $metrics,
            );

            $totals['disbursed_count'] += $metrics['disbursed_count'];
            $totals['disbursed_amount'] = bcadd($totals['disbursed_amount'], $metrics['disbursed_amount'], 2);
            $totals['collected_count'] += $metrics['collected_count'];
            $totals['collected_amount'] = bcadd($totals['collected_amount'], $metrics['collected_amount'], 2);
            $totals['savings_deposits'] = bcadd($totals['savings_deposits'], $metrics['savings_deposits'], 2);
            $totals['savings_withdrawals'] = bcadd($totals['savings_withdrawals'], $metrics['savings_withdrawals'], 2);
            $totals['new_members'] += $metrics['new_members'];
            $totals['active_loans'] += $metrics['active_loans'];
            $totals['outstanding'] = bcadd($totals['outstanding'], $metrics['outstanding'], 2);
        }

        return [
            'from' => $from,
            'to' => $to,
            'totals' => $totals,
            'branches' => $branches,
        ];
    }

    /**
     * All consolidation metrics for one branch over a date range.
     * Active loans and outstanding are point-in-time figures (as of
     * now); the rest are movements inside the range.
     */
    private function branchMetrics(Branch $branch, string $from, string $to): array
    {
        $disbursed = Loan::query()
            ->whereHas('member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereDate('disbursement_date', '>=', $from)
            ->whereDate('disbursement_date', '<=', $to)
            ->pluck('principal');

        $collected = Repayment::query()
            ->whereHas('loan.member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->whereNull('reversed_at')
            ->whereNull('reversal_of_id')
            ->pluck('amount');

        $savingsDeposits = SavingsTransaction::query()
            ->whereHas('savingsAccount.member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereDate('txn_date', '>=', $from)
            ->whereDate('txn_date', '<=', $to)
            ->where('txn_type', 'deposit')
            ->pluck('amount')
            ->reduce(fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2), '0.00');

        $savingsWithdrawals = SavingsTransaction::query()
            ->whereHas('savingsAccount.member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereDate('txn_date', '>=', $from)
            ->whereDate('txn_date', '<=', $to)
            ->where('txn_type', 'withdrawal')
            ->pluck('amount')
            ->reduce(fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2), '0.00');

        $newMembers = Member::query()
            ->whereHas('centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->count();

        $activeLoans = Loan::query()
            ->whereHas('member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereIn('status', ['active', 'arrears'])
            ->count();

        $outstanding = Loan::query()
            ->whereHas('member.centre', fn ($query) => $query->where('branch_id', $branch->id))
            ->whereIn('status', ['active', 'arrears'])
            ->get(['outstanding_principal', 'outstanding_interest'])
            ->reduce(
                fn (string $carry, Loan $loan): string => bcadd(
                    $carry,
                    bcadd((string) $loan->outstanding_principal, (string) $loan->outstanding_interest, 2),
                    2
                ),
                '0.00'
            );

        return [
            'disbursed_count' => $disbursed->count(),
            'disbursed_amount' => $disbursed->reduce(
                fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2),
                '0.00'
            ),
            'collected_count' => $collected->count(),
            'collected_amount' => $collected->reduce(
                fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2),
                '0.00'
            ),
            'savings_deposits' => $savingsDeposits,
            'savings_withdrawals' => $savingsWithdrawals,
            'new_members' => $newMembers,
            'active_loans' => $activeLoans,
            'outstanding' => $outstanding,
        ];
    }

    private function metric(mixed $target, string $actual): array
    {
        $targetString = $target === null ? '0.00' : (string) $target;

        return [
            'target' => $targetString,
            'actual' => $actual,
            // No target set (or a zero target) means 0% achievement —
            // always a usable percentage string, never null.
            'achievement' => $target === null || bccomp($targetString, '0', 2) <= 0
                ? '0.00'
                : self::round2(bcmul(bcdiv($actual, $targetString, 6), '100', 6)),
        ];
    }

    /**
     * @return array{0: string, 1: string}  First and last day of a YYYY-MM period.
     */
    private function periodRange(string $period): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw ValidationException::withMessages([
                'period' => 'Period must be in YYYY-MM format.',
            ]);
        }

        $from = $period.'-01';
        $to = Carbon::parse($from)->endOfMonth()->toDateString();

        return [$from, $to];
    }

    /**
     * Round a decimal string to 2 places, half away from zero,
     * using bcmath only (no floats).
     */
    private static function round2(string $value): string
    {
        if (bccomp($value, '0', 8) < 0) {
            return bcsub($value, '0.005', 2);
        }

        return bcadd($value, '0.005', 2);
    }
}
