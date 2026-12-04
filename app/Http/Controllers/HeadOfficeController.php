<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BranchReportService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HeadOfficeController extends Controller
{
    public function __construct(
        protected BranchReportService $branchReports,
        protected ReportService $reports,
    ) {
    }

    public function dashboard(Request $request): View
    {
        $this->authorize('head-office.dashboard');

        $date = (string) ($request->input('date') ?? Carbon::today()->toDateString());
        $from = (string) ($request->input('from') ?? Carbon::now()->startOfMonth()->toDateString());
        $to = (string) ($request->input('to') ?? Carbon::now()->endOfMonth()->toDateString());
        $period = (string) ($request->input('period') ?? Carbon::now()->format('Y-m'));

        $summary = $this->branchReports->headOfficeSummary($from, $to);
        $consolidation = $this->branchReports->dailyConsolidation(Carbon::parse($date));

        $branches = Branch::query()->orderBy('name')->get();

        $targetVsAchievement = [];
        foreach ($branches as $branch) {
            $targetVsAchievement[] = self::flattenTargetVsAchievement(
                $this->branchReports->targetVsAchievement($branch, $period)
            );
        }

        $officerPerformance = [];
        foreach ($branches as $branch) {
            foreach ($this->branchReports->officerPerformance($branch, $from, $to) as $row) {
                $officerPerformance[] = $row;
            }
        }

        return view('head-office.dashboard', [
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'summary' => $summary,
            'consolidation' => $consolidation,
            'branches' => $branches,
            'targetVsAchievement' => $targetVsAchievement,
            'officerPerformance' => $officerPerformance,
        ]);
    }

    public function branchReport(Request $request, Branch $branch): View
    {
        $this->authorize('head-office.branch-report', $branch);

        $period = (string) ($request->input('period') ?? Carbon::now()->format('Y-m'));

        return view('head-office.branch-report', [
            'branch' => $branch,
            'period' => $period,
            'monthly' => $this->branchReports->monthlyConsolidation($branch, $period),
            'targetVsAchievement' => self::flattenTargetVsAchievement(
                $this->branchReports->targetVsAchievement($branch, $period)
            ),
        ]);
    }

    public function consolidated(Request $request): View|Response|StreamedResponse
    {
        $this->authorize('head-office.consolidated');

        $from = (string) ($request->input('from') ?? Carbon::now()->startOfMonth()->toDateString());
        $to = (string) ($request->input('to') ?? Carbon::now()->endOfMonth()->toDateString());
        $format = (string) ($request->input('format') ?? '');

        $summary = $this->branchReports->headOfficeSummary($from, $to);
        $rows = $summary['branches'] ?? [];
        $headers = [
            'branch_name' => 'Branch',
            'branch_code' => 'Code',
            'disbursed_count' => 'Disbursed (count)',
            'disbursed_amount' => 'Disbursed Amount',
            'collected_count' => 'Collected (count)',
            'collected_amount' => 'Collected Amount',
            'savings_deposits' => 'Savings Deposits',
            'savings_withdrawals' => 'Savings Withdrawals',
            'new_members' => 'New Members',
            'active_loans' => 'Active Loans',
            'outstanding' => 'Outstanding',
        ];

        if ($format === 'csv') {
            return response($this->reports->toCsv($rows, $headers), 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="head-office-consolidated.csv"',
            ]);
        }

        if ($format === 'xlsx') {
            return $this->reports->toExcel($rows, $headers, 'Head Office Consolidated');
        }

        if ($format === 'pdf') {
            return $this->reports->toPdf($rows, $headers, 'Head Office Consolidated');
        }

        return view('head-office.consolidated', [
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'rows' => $rows,
        ]);
    }

    /**
     * Flatten a BranchReportService::targetVsAchievement() result into
     * the flat shape the head-office views render: target / actual /
     * percentage keys per metric.
     */
    private static function flattenTargetVsAchievement(array $tva): array
    {
        $metrics = $tva['metrics'] ?? [];

        $flat = [
            'branch_id' => $tva['branch_id'] ?? null,
            'branch_name' => $tva['branch_name'] ?? $tva['branch'] ?? '',
            'branch' => $tva['branch_name'] ?? $tva['branch'] ?? '',
            'period' => $tva['period'] ?? '',
        ];

        foreach (['disbursement', 'collection', 'new_members', 'savings'] as $metric) {
            $flat['target_'.$metric] = $metrics[$metric]['target'] ?? '0.00';
            $flat['actual_'.$metric] = $metrics[$metric]['actual'] ?? '0.00';
            $flat[$metric.'_pct'] = $metrics[$metric]['achievement'] ?? '0.00';
        }

        return $flat;
    }
}
