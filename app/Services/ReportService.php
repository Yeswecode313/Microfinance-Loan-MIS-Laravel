<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Branch;
use App\Models\Centre;
use App\Models\Loan;
use App\Models\LoanSchedule;
use App\Models\Member;
use App\Models\Repayment;
use App\Models\RepaymentAllocation;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Portfolio reports: outstanding, PAR>30, OTR, disbursements,
 * collections and the dashboard summary, plus CSV / Excel / PDF
 * exporters.
 *
 * OTR note: every repayment's split across instalments is stored in
 * repayment_allocations, so on-time collection is measured per
 * instalment: an amount allocated to an instalment counts as on time
 * only when the repayment's payment date is on or before that
 * instalment's own due date, capped at the instalment's total due.
 * The same rule is used by BranchReportService so the two reports
 * agree.
 */
class ReportService
{
    /**
     * Outstanding loans, optionally scoped to one branch / centre.
     * Rows carry loan_no, member, branch, centre, principal,
     * outstanding principal / interest / total and status, plus
     * portfolio totals.
     */
    public function outstanding(?Branch $branch = null, ?Centre $centre = null): array
    {
        $query = Loan::query()
            ->with(['member.centre.branch'])
            ->whereIn('status', ['disbursed', 'active', 'arrears'])
            ->where(function ($query): void {
                $query->where('outstanding_principal', '>', 0)
                    ->orWhere('outstanding_interest', '>', 0);
            });

        if ($branch !== null) {
            $query->whereHas('member.centre', fn ($q) => $q->where('branch_id', $branch->id));
        }

        if ($centre !== null) {
            $query->whereHas('member', fn ($q) => $q->where('centre_id', $centre->id));
        }

        $rows = [];
        $totalPrincipal = '0.00';
        $totalOutstandingPrincipal = '0.00';
        $totalOutstandingInterest = '0.00';

        foreach ($query->orderBy('loan_no')->get() as $loan) {
            $outstandingTotal = bcadd(
                (string) $loan->outstanding_principal,
                (string) $loan->outstanding_interest,
                2
            );

            $rows[] = [
                'loan_no' => $loan->loan_no,
                'member' => $loan->member?->full_name ?? '',
                'branch' => $loan->member?->centre?->branch?->name ?? '',
                'centre' => $loan->member?->centre?->name ?? '',
                'principal' => (string) $loan->principal,
                'outstanding_principal' => (string) $loan->outstanding_principal,
                'outstanding_interest' => (string) $loan->outstanding_interest,
                'outstanding_total' => $outstandingTotal,
                'status' => $loan->status,
            ];

            $totalPrincipal = bcadd($totalPrincipal, (string) $loan->principal, 2);
            $totalOutstandingPrincipal = bcadd($totalOutstandingPrincipal, (string) $loan->outstanding_principal, 2);
            $totalOutstandingInterest = bcadd($totalOutstandingInterest, (string) $loan->outstanding_interest, 2);
        }

        return [
            'rows' => $rows,
            'totals' => [
                'count' => count($rows),
                'principal' => $totalPrincipal,
                'outstanding_principal' => $totalOutstandingPrincipal,
                'outstanding_interest' => $totalOutstandingInterest,
                'outstanding_total' => bcadd($totalOutstandingPrincipal, $totalOutstandingInterest, 2),
                'total_outstanding' => bcadd($totalOutstandingPrincipal, $totalOutstandingInterest, 2),
            ],
        ];
    }

    /**
     * PAR>30: loans with any instalment overdue by more than 30 days.
     * par30_ratio = at-risk outstanding / total outstanding, as a
     * 2-decimal string, with a percent form alongside it.
     *
     * When a branch is given, both the at-risk loans and the
     * denominator are scoped to that branch, so a branch-restricted
     * user only ever sees their own branch's ratio.
     */
    public function par30(?Branch $branch = null): array
    {
        $cutoff = Carbon::today()->subDays(30)->toDateString();

        $atRiskLoanIds = LoanSchedule::query()
            ->whereDate('due_date', '<=', $cutoff)
            ->whereRaw('paid_amount < total_due')
            ->distinct()
            ->pluck('loan_id');

        // Oldest unpaid instalment per at-risk loan, for the report's
        // "overdue days" column (days since the earliest missed due date).
        $oldestDue = LoanSchedule::query()
            ->whereIn('loan_id', $atRiskLoanIds)
            ->whereDate('due_date', '<=', $cutoff)
            ->whereRaw('paid_amount < total_due')
            ->selectRaw('loan_id, MIN(due_date) as oldest_due')
            ->groupBy('loan_id')
            ->pluck('oldest_due', 'loan_id');

        $loans = Loan::query()
            ->whereIn('id', $atRiskLoanIds)
            ->whereIn('status', ['active', 'arrears'])
            ->when($branch !== null, fn ($query) => $query->whereHas(
                'member.centre',
                fn ($q) => $q->where('branch_id', $branch->id)
            ))
            ->with(['member.centre.branch'])
            ->orderBy('loan_no')
            ->get();

        $rows = [];
        $atRisk = '0.00';

        foreach ($loans as $loan) {
            $outstandingTotal = bcadd(
                (string) $loan->outstanding_principal,
                (string) $loan->outstanding_interest,
                2
            );

            $rows[] = [
                'loan_no' => $loan->loan_no,
                'member' => $loan->member?->full_name ?? '',
                'branch' => $loan->member?->centre?->branch?->name ?? '',
                'centre' => $loan->member?->centre?->name ?? '',
                'overdue_days' => $oldestDue->has($loan->id)
                    ? Carbon::parse($oldestDue[$loan->id])->diffInDays(Carbon::today())
                    : 0,
                'outstanding_total' => $outstandingTotal,
                'outstanding' => $outstandingTotal,
                'status' => $loan->status,
            ];

            $atRisk = bcadd($atRisk, $outstandingTotal, 2);
        }

        $totalOutstanding = $this->totalOutstanding($branch);

        $ratio = bccomp($totalOutstanding, '0', 2) > 0
            ? self::round2(bcmul(bcdiv($atRisk, $totalOutstanding, 6), '100', 6))
            : '0.00';

        return [
            'rows' => $rows,
            'loans' => $rows,
            'par30_amount' => $atRisk,
            'atRiskOutstanding' => $atRisk,
            'total_outstanding' => $totalOutstanding,
            'totalOutstanding' => $totalOutstanding,
            'par30_ratio' => $ratio,
            'par30Ratio' => $ratio,
            'par30_ratio_percent' => $ratio.'%',
        ];
    }

    /**
     * OTR (On-Time Recovery) for a period: amount due in the period
     * vs amount collected on time; ratio as a 2-decimal string with a
     * percent form alongside it.
     *
     * Per-instalment rule: for each instalment due in the period, the
     * amount allocated to it (from repayment_allocations) counts as
     * on time only when the repayment's payment date is on or before
     * that instalment's own due date — a payment late against its own
     * instalment is late even when it falls inside the period, and a
     * payment made before the period started still counts when it was
     * on time for its instalment. Reversed repayments and reversal
     * entries are excluded. On-time collection for one instalment is
     * capped at its total due.
     *
     * When a branch is given, dues and collections are scoped to
     * loans of that branch only.
     */
    public function otr(string $from, string $to, ?Branch $branch = null): array
    {
        $schedules = LoanSchedule::query()
            ->when($branch !== null, fn ($query) => $query->whereHas(
                'loan.member.centre',
                fn ($q) => $q->where('branch_id', $branch->id)
            ))
            ->whereDate('due_date', '>=', $from)
            ->whereDate('due_date', '<=', $to)
            ->get(['id', 'due_date', 'total_due']);

        $due = $schedules->reduce(
            fn (string $carry, LoanSchedule $schedule): string => bcadd($carry, (string) $schedule->total_due, 2),
            '0.00'
        );

        $onTime = '0.00';

        if ($schedules->isNotEmpty()) {
            $allocations = RepaymentAllocation::query()
                ->whereIn('loan_schedule_id', $schedules->pluck('id'))
                ->whereHas('repayment', fn ($query) => $query
                    ->whereNull('reversed_at')
                    ->whereNull('reversal_of_id'))
                ->with('repayment:id,payment_date')
                ->get()
                ->groupBy('loan_schedule_id');

            foreach ($schedules as $schedule) {
                $dueDate = $schedule->due_date instanceof Carbon
                    ? $schedule->due_date->toDateString()
                    : (string) $schedule->due_date;

                $collected = '0.00';

                foreach ($allocations->get($schedule->id, []) as $allocation) {
                    $paymentDate = $allocation->repayment?->payment_date instanceof Carbon
                        ? $allocation->repayment->payment_date->toDateString()
                        : (string) $allocation->repayment?->payment_date;

                    if ($paymentDate === '' || $paymentDate > $dueDate) {
                        continue;
                    }

                    $collected = bcadd(
                        $collected,
                        bcadd((string) $allocation->principal_amount, (string) $allocation->interest_amount, 2),
                        2
                    );
                }

                // On-time collection for one instalment cannot exceed its due amount.
                $onTime = bcadd($onTime, bccomp($collected, (string) $schedule->total_due, 2) > 0
                    ? (string) $schedule->total_due
                    : $collected, 2);
            }
        }

        $ratio = bccomp($due, '0', 2) > 0
            ? self::round2(bcmul(bcdiv($onTime, $due, 6), '100', 6))
            : '0.00';

        return [
            'from' => $from,
            'to' => $to,
            'amount_due' => $due,
            'due' => $due,
            'collected_on_time' => $onTime,
            'collectedOnTime' => $onTime,
            'otr_ratio' => $ratio,
            'otrRatio' => $ratio,
            'otr_ratio_percent' => $ratio.'%',
        ];
    }

    /**
     * Loans disbursed in a period, with count and amount totals.
     * When a branch is given, only that branch's loans are listed.
     */
    public function disbursements(string $from, string $to, ?Branch $branch = null): array
    {
        $loans = Loan::query()
            ->with(['member.centre.branch'])
            ->when($branch !== null, fn ($query) => $query->whereHas(
                'member.centre',
                fn ($q) => $q->where('branch_id', $branch->id)
            ))
            ->whereDate('disbursement_date', '>=', $from)
            ->whereDate('disbursement_date', '<=', $to)
            ->orderBy('disbursement_date')
            ->orderBy('loan_no')
            ->get();

        $rows = [];
        $total = '0.00';

        foreach ($loans as $loan) {
            $rows[] = [
                'loan_no' => $loan->loan_no,
                'member' => $loan->member?->full_name ?? '',
                'branch' => $loan->member?->centre?->branch?->name ?? '',
                'disbursement_date' => $loan->disbursement_date instanceof Carbon
                    ? $loan->disbursement_date->toDateString()
                    : (string) $loan->disbursement_date,
                'principal' => (string) $loan->principal,
                'status' => $loan->status,
            ];

            $total = bcadd($total, (string) $loan->principal, 2);
        }

        return [
            'rows' => $rows,
            'totals' => ['count' => count($rows), 'amount' => $total],
        ];
    }

    /**
     * Repayments collected in a period. Reversed repayments and
     * reversal entries are excluded, so the total is money actually
     * held. Rows carry receipt, loan, member, principal / interest
     * split, payment date and collector, plus totals.
     * When a branch is given, only that branch's repayments are listed.
     */
    public function collections(string $from, string $to, ?Branch $branch = null): array
    {
        $repayments = Repayment::query()
            ->with(['loan.member.centre.branch'])
            ->when($branch !== null, fn ($query) => $query->whereHas(
                'loan.member.centre',
                fn ($q) => $q->where('branch_id', $branch->id)
            ))
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to)
            ->whereNull('reversed_at')
            ->whereNull('reversal_of_id')
            ->orderBy('payment_date')
            ->orderBy('receipt_no')
            ->get();

        $rows = [];
        $total = '0.00';
        $totalPrincipal = '0.00';
        $totalInterest = '0.00';

        foreach ($repayments as $repayment) {
            $rows[] = [
                'receipt_no' => $repayment->receipt_no,
                'loan_no' => $repayment->loan?->loan_no ?? '',
                'member' => $repayment->loan?->member?->full_name ?? '',
                'branch' => $repayment->loan?->member?->centre?->branch?->name ?? '',
                'amount' => (string) $repayment->amount,
                'principal_part' => (string) $repayment->principal_part,
                'interest_part' => (string) $repayment->interest_part,
                'payment_date' => $repayment->payment_date instanceof Carbon
                    ? $repayment->payment_date->toDateString()
                    : (string) $repayment->payment_date,
                'collected_by' => $repayment->collected_by,
            ];

            $total = bcadd($total, (string) $repayment->amount, 2);
            $totalPrincipal = bcadd($totalPrincipal, (string) $repayment->principal_part, 2);
            $totalInterest = bcadd($totalInterest, (string) $repayment->interest_part, 2);
        }

        return [
            'rows' => $rows,
            'totals' => [
                'count' => count($rows),
                'amount' => $total,
                'principal' => $totalPrincipal,
                'interest' => $totalInterest,
            ],
        ];
    }

    /**
     * Dashboard summary: total outstanding, PAR>30 amount + ratio,
     * OTR for the last 30 days, today's collections, and counts of
     * members, active loans and branches.
     */
    public function dashboard(): array
    {
        $today = Carbon::today()->toDateString();
        $par = $this->par30();
        $otr = $this->otr(Carbon::today()->subDays(30)->toDateString(), $today);

        $todayCollections = $this->sumValidRepayments(
            Repayment::query()->whereDate('payment_date', $today)
        );

        $activeLoans = Loan::query()
            ->whereIn('status', ['active', 'arrears'])
            ->count();

        return [
            'total_outstanding' => $this->totalOutstanding(),
            'totalOutstanding' => $this->totalOutstanding(),
            'par30_amount' => $par['par30_amount'],
            'par30Amount' => $par['par30_amount'],
            'par30_ratio' => $par['par30_ratio'],
            'par30Ratio' => $par['par30_ratio'],
            'par30_ratio_percent' => $par['par30_ratio_percent'],
            'otr_last_30_days' => $otr['otr_ratio'],
            'otr' => $otr['otr_ratio'],
            'otr_last_30_days_percent' => $otr['otr_ratio_percent'],
            'today_collections' => $todayCollections,
            'todayCollections' => $todayCollections,
            'counts' => [
                'members' => Member::query()->count(),
                'active_loans' => $activeLoans,
                'branches' => Branch::query()->count(),
            ],
            'memberCount' => Member::query()->count(),
            'activeLoanCount' => $activeLoans,
            'branchCount' => Branch::query()->count(),
        ];
    }

    /**
     * CSV export. $headers is either a list of column names (used as
     * both labels and row keys) or an associative [row key => label]
     * map. Returns the CSV content as a string.
     */
    public function toCsv(array $rows, array $headers): string
    {
        $keys = array_keys($headers);
        $isAssoc = $keys !== range(0, count($headers) - 1);
        $labels = $isAssoc ? array_values($headers) : $headers;
        $columns = $isAssoc ? $keys : $headers;

        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fputcsv($handle, $labels);

        foreach ($rows as $row) {
            $line = [];

            foreach ($columns as $key) {
                $line[] = $row[$key] ?? '';
            }

            fputcsv($handle, $line);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }

    /**
     * Excel export via PhpSpreadsheet, returned as a streamed
     * download response.
     */
    public function toExcel(array $rows, array $headers, string $title): StreamedResponse
    {
        $keys = array_keys($headers);
        $isAssoc = $keys !== range(0, count($headers) - 1);
        $labels = $isAssoc ? array_values($headers) : $headers;
        $columns = $isAssoc ? $keys : $headers;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));
        $sheet->fromArray([$labels], null, 'A1');

        $data = [];

        foreach ($rows as $row) {
            $line = [];

            foreach ($columns as $key) {
                $line[] = $row[$key] ?? '';
            }

            $data[] = $line;
        }

        if ($data !== []) {
            $sheet->fromArray($data, null, 'A2');
        }

        foreach (range(1, count($labels)) as $columnIndex) {
            $sheet->getColumnDimensionByColumn($columnIndex)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = Str::slug($title).'.xlsx';

        return response()->streamDownload(
            function () use ($writer): void {
                $writer->save('php://output');
            },
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * PDF export via dompdf, returned as a streamed download
     * response. The table is built as HTML (no view file needed).
     */
    public function toPdf(array $rows, array $headers, string $title): Response
    {
        $keys = array_keys($headers);
        $isAssoc = $keys !== range(0, count($headers) - 1);
        $labels = $isAssoc ? array_values($headers) : $headers;
        $columns = $isAssoc ? $keys : $headers;

        $html = '<h2>'.e($title).'</h2>';
        $html .= '<table border="1" cellspacing="0" cellpadding="4" style="border-collapse: collapse; font-size: 11px; width: 100%;">';
        $html .= '<thead><tr>';

        foreach ($labels as $label) {
            $html .= '<th style="background: #1e3a5f; color: #ffffff;">'.e((string) $label).'</th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';

            foreach ($columns as $key) {
                $html .= '<td>'.e((string) ($row[$key] ?? '')).'</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download(Str::slug($title).'.pdf');
    }

    /**
     * Total outstanding (principal + interest) across active and
     * arrears loans, optionally scoped to one branch.
     */
    private function totalOutstanding(?Branch $branch = null): string
    {
        return Loan::query()
            ->whereIn('status', ['active', 'arrears'])
            ->when($branch !== null, fn ($query) => $query->whereHas(
                'member.centre',
                fn ($q) => $q->where('branch_id', $branch->id)
            ))
            ->get(['outstanding_principal', 'outstanding_interest'])
            ->reduce(
                fn (string $carry, Loan $loan): string => bcadd(
                    $carry,
                    bcadd((string) $loan->outstanding_principal, (string) $loan->outstanding_interest, 2),
                    2
                ),
                '0.00'
            );
    }

    /**
     * Sum of valid repayment amounts in a query: reversed repayments
     * and reversal entries are excluded.
     */
    private function sumValidRepayments(mixed $query): string
    {
        return $query
            ->whereNull('reversed_at')
            ->whereNull('reversal_of_id')
            ->pluck('amount')
            ->reduce(fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2), '0.00');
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
