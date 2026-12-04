<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Centre;
use App\Services\ReportService;
use App\Support\BranchScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reports,
    ) {
    }

    /**
     * The branch a report is scoped to for this request.
     *
     * A branch-restricted user (field officer) may only see their own
     * branch: an explicit ?branch_id for another branch is rejected
     * with 403, and with no parameter the report is clamped to their
     * own branch. Unrestricted users may pass any branch, or none
     * (all branches).
     */
    protected function scopedBranch(Request $request): ?Branch
    {
        $restrictedId = BranchScope::restrictedBranchId($request->user());

        if ($restrictedId !== null) {
            if ($request->filled('branch_id') && (int) $request->input('branch_id') !== $restrictedId) {
                abort(403, 'You may only view reports for your own branch.');
            }

            return Branch::query()->find($restrictedId);
        }

        return $request->filled('branch_id')
            ? Branch::query()->find((int) $request->input('branch_id'))
            : null;
    }

    /**
     * Reject a centre filter that belongs to a branch the user may
     * not see (a branch-restricted user asking for another branch's
     * centre).
     */
    protected function assertCentreVisible(Request $request, ?Centre $centre): void
    {
        $restrictedId = BranchScope::restrictedBranchId($request->user());

        if ($restrictedId !== null && $centre !== null && (int) $centre->branch_id !== $restrictedId) {
            abort(403, 'You may only view reports for your own branch.');
        }
    }

    public function index(): View
    {
        return view('reports.index', [
            'reports' => [
                ['name' => 'Outstanding', 'route' => 'reports.outstanding', 'description' => 'Outstanding principal and interest per loan, member, centre and branch.'],
                ['name' => 'PAR>30', 'route' => 'reports.par30', 'description' => 'Portfolio at risk over 30 days, with the at-risk ratio.'],
                ['name' => 'OTR', 'route' => 'reports.otr', 'description' => 'On-time recovery for a period.'],
                ['name' => 'Disbursements', 'route' => 'reports.disbursements', 'description' => 'Loans disbursed in a period.'],
                ['name' => 'Collections', 'route' => 'reports.collections', 'description' => 'Repayments collected in a period.'],
            ],
        ]);
    }

    public function outstanding(Request $request): View|Response|StreamedResponse
    {
        $branch = $this->scopedBranch($request);
        $centre = $request->filled('centre_id') ? Centre::query()->find((int) $request->input('centre_id')) : null;
        $this->assertCentreVisible($request, $centre);

        $data = $this->reports->outstanding($branch, $centre);
        $rows = $data['rows'] ?? $data;
        $totals = $data['totals'] ?? [];

        return $this->respond($request, (array) $rows, ['loan_no' => 'Loan No', 'member' => 'Member', 'branch' => 'Branch', 'centre' => 'Centre', 'principal' => 'Principal', 'outstanding_principal' => 'Outstanding Principal', 'outstanding_interest' => 'Outstanding Interest', 'outstanding_total' => 'Outstanding Total', 'status' => 'Status'], 'outstanding', 'reports.outstanding', [
            'rows' => $rows,
            'totals' => $totals,
            'branch' => $branch,
            'centre' => $centre,
        ]);
    }

    public function par30(Request $request): View|Response|StreamedResponse
    {
        $data = $this->reports->par30($this->scopedBranch($request));
        $rows = $data['rows'] ?? $data;
        $ratio = $data['par30_ratio'] ?? $data['par30Ratio'] ?? $data['ratio'] ?? '0.00';
        $amount = $data['par30_amount'] ?? $data['atRiskOutstanding'] ?? '0.00';

        return $this->respond($request, (array) $rows, ['loan_no' => 'Loan No', 'member' => 'Member', 'branch' => 'Branch', 'centre' => 'Centre', 'overdue_days' => 'Overdue Days', 'outstanding_total' => 'Outstanding', 'status' => 'Status'], 'par30', 'reports.par30', [
            'rows' => $rows,
            'par30Ratio' => $ratio,
            'par30Amount' => $amount,
            'totals' => ['par30_amount' => $amount, 'par30_ratio' => $ratio],
        ]);
    }

    public function otr(Request $request): View|Response|StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $data = $this->reports->otr($from, $to, $this->scopedBranch($request));
        // OTR is a single summary figure for the period, not a row list:
        // present it as one row so the table and the exports agree.
        $rows = [[
            'period' => $from.' to '.$to,
            'from' => $from,
            'to' => $to,
            'due' => $data['amount_due'] ?? '0.00',
            'amount_due' => $data['amount_due'] ?? '0.00',
            'collected_on_time' => $data['collected_on_time'] ?? '0.00',
            'otr' => $data['otr_ratio'] ?? '0.00',
            'ratio' => $data['otr_ratio'] ?? '0.00',
        ]];

        return $this->respond($request, $rows, ['period' => 'Period', 'due' => 'Amount Due', 'collected_on_time' => 'Amount Collected On Time', 'otr' => 'OTR (%)'], 'otr', 'reports.otr', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'otr' => $data['otr_ratio'] ?? '0.00',
            'totals' => $data,
        ]);
    }

    public function disbursements(Request $request): View|Response|StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $data = $this->reports->disbursements($from, $to, $this->scopedBranch($request));
        $rows = $data['rows'] ?? $data;

        return $this->respond($request, (array) $rows, ['loan_no' => 'Loan No', 'member' => 'Member', 'branch' => 'Branch', 'disbursement_date' => 'Disbursement Date', 'principal' => 'Principal', 'status' => 'Status'], 'disbursements', 'reports.disbursements', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function collections(Request $request): View|Response|StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $data = $this->reports->collections($from, $to, $this->scopedBranch($request));
        $rows = $data['rows'] ?? $data;

        return $this->respond($request, (array) $rows, ['receipt_no' => 'Receipt No', 'loan_no' => 'Loan No', 'member' => 'Member', 'branch' => 'Branch', 'payment_date' => 'Payment Date', 'amount' => 'Amount', 'principal_part' => 'Principal Part', 'interest_part' => 'Interest Part', 'collected_by' => 'Collected By'], 'collections', 'reports.collections', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function period(Request $request): array
    {
        $from = (string) ($request->input('from') ?? Carbon::now()->startOfMonth()->toDateString());
        $to = (string) ($request->input('to') ?? Carbon::now()->endOfMonth()->toDateString());

        return [$from, $to];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @param  array<string, string>  $headers  [row key => column label]
     */
    protected function respond(Request $request, array $rows, array $headers, string $slug, string $view, array $viewData): View|Response|StreamedResponse
    {
        $format = (string) ($request->input('format') ?? '');

        if ($format === 'csv') {
            return response($this->reports->toCsv($rows, $headers), 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$slug}.csv\"",
            ]);
        }

        if ($format === 'xlsx') {
            return $this->reports->toExcel($rows, $headers, $slug);
        }

        if ($format === 'pdf') {
            return $this->reports->toPdf($rows, $headers, $slug);
        }

        return view($view, $viewData);
    }
}
