<?php

declare(strict_types=1);

use App\Models\RepaymentAllocation;
use App\Services\BranchReportService;
use App\Services\RepaymentService;
use App\Services\ReportService;
use Carbon\Carbon;

/*
 * Repayment allocations and per-instalment OTR.
 *
 * Shared scenario (frozen at 2026-01-01 for disbursement): one loan of
 * 10000.00, flat 2% over 6 months, total 11200.00. Instalments 1-5 are
 * 1866.67 each (principal 1666.67 + interest 200.00), instalment 6 is
 * 1866.65; due 2026-02-01 through 2026-07-01.
 */
beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $this->admin = actingAsRole('admin');
    $this->branch = makeBranch('DHA', 'Banani');
    $this->centre = makeCentre($this->branch);
    $member = makeMember($this->centre);

    $this->loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $this->admin
    );
});

/**
 * Instalment rows of the shared loan, keyed by installment_no.
 */
function scheduleRows($loan): array
{
    return $loan->fresh()->schedules()
        ->orderBy('installment_no')
        ->get()
        ->keyBy('installment_no')
        ->all();
}

test('recording a repayment stores its instalment allocations', function (): void {
    $sheet = makeCollectionSheet($this->centre, '2026-02-01', 'Rahim Uddin');

    $repayment = app(RepaymentService::class)->record(
        $sheet, $this->loan->fresh(), '2000.00', '2026-02-01', 'Rahim Uddin', $this->admin
    );

    // 2000.00 settles instalment 1 in full (interest 200.00 + principal
    // 1666.67) and 133.33 of instalment 2's interest.
    $allocations = RepaymentAllocation::where('repayment_id', $repayment->id)
        ->orderBy('loan_schedule_id')
        ->get();

    expect($allocations)->toHaveCount(2);
    assertMoneyEquals('1666.67', (string) $allocations[0]->principal_amount);
    assertMoneyEquals('200.00', (string) $allocations[0]->interest_amount);
    assertMoneyEquals('0.00', (string) $allocations[1]->principal_amount);
    assertMoneyEquals('133.33', (string) $allocations[1]->interest_amount);

    $rows = scheduleRows($this->loan);
    assertMoneyEquals('1866.67', (string) $rows[1]->paid_amount);
    expect($rows[1]->status)->toBe('paid');
    assertMoneyEquals('133.33', (string) $rows[2]->paid_amount);
    expect($rows[2]->status)->toBe('partial');
});

test('reversing an older repayment after a later one restores the exact instalments', function (): void {
    $sheetOne = makeCollectionSheet($this->centre, '2026-02-01', 'Rahim Uddin');
    $first = app(RepaymentService::class)->record(
        $sheetOne, $this->loan->fresh(), '2000.00', '2026-02-01', 'Rahim Uddin', $this->admin
    );

    $sheetTwo = makeCollectionSheet($this->centre, '2026-03-01', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheetTwo, $this->loan->fresh(), '2000.00', '2026-03-01', 'Rahim Uddin', $this->admin
    );

    // After both repayments: instalment 1 paid in full, instalment 2
    // paid in full (133.33 + 1733.34), instalment 3 partial at 266.66.
    $rows = scheduleRows($this->loan);
    assertMoneyEquals('1866.67', (string) $rows[1]->paid_amount);
    assertMoneyEquals('1866.67', (string) $rows[2]->paid_amount);
    assertMoneyEquals('266.66', (string) $rows[3]->paid_amount);
    assertMoneyEquals('7200.00', totalOutstanding($this->loan->fresh()));

    // Reverse the OLDER repayment. The old newest-first unwind would
    // have taken 2000.00 off instalments 3 and 2; the exact restore
    // takes 1866.67 off instalment 1 and 133.33 off instalment 2 only.
    app(RepaymentService::class)->reverse($first->fresh(), $this->admin, 'Wrong member collected');

    $rows = scheduleRows($this->loan);
    assertMoneyEquals('0.00', (string) $rows[1]->paid_amount, 'Instalment 1 must be fully restored.');
    expect($rows[1]->status)->toBe('pending');
    assertMoneyEquals('1733.34', (string) $rows[2]->paid_amount, 'Only the 133.33 the first repayment put on instalment 2 is removed.');
    expect($rows[2]->status)->toBe('partial');
    assertMoneyEquals('266.66', (string) $rows[3]->paid_amount, 'The later repayment on instalment 3 is untouched.');
    expect($rows[3]->status)->toBe('partial');

    $loan = $this->loan->fresh();
    assertMoneyEquals('8266.67', (string) $loan->outstanding_principal);
    assertMoneyEquals('933.33', (string) $loan->outstanding_interest);
    assertMoneyEquals('9200.00', totalOutstanding($loan));

    expect($first->fresh()->reversed_at)->not->toBeNull();

    // The stored allocation rows survive as the audit trail of what
    // the original repayment settled.
    expect(RepaymentAllocation::where('repayment_id', $first->id)->count())->toBe(2);
});

test('otr counts a payment late against its own due date as late even when inside the period', function (): void {
    $sheet = makeCollectionSheet($this->centre, '2026-02-10', 'Rahim Uddin');

    // Instalment 1 (1866.67) is due 2026-02-01; paid 2026-02-10 — late
    // against its own due date, but inside the Feb-Mar period. The old
    // rule compared against the latest due date in the period
    // (2026-03-01) and would have counted this as on time.
    app(RepaymentService::class)->record(
        $sheet, $this->loan->fresh(), '1866.67', '2026-02-10', 'Rahim Uddin', $this->admin
    );

    $result = app(ReportService::class)->otr('2026-02-01', '2026-03-31');

    assertMoneyEquals('3733.34', (string) pickValue($result, ['due', 'due_amount', 'total_due']));
    assertMoneyEquals('0.00', (string) pickValue($result, ['collectedOnTime', 'collected_on_time']));
    expect(abs((float) pickValue($result, ['otrRatio', 'otr_ratio', 'ratio']) - 0.00))->toBeLessThan(0.01);
});

test('otr counts a payment made on or before its instalment due date as on time', function (): void {
    $sheet = makeCollectionSheet($this->centre, '2026-02-01', 'Rahim Uddin');

    app(RepaymentService::class)->record(
        $sheet, $this->loan->fresh(), '1866.67', '2026-02-01', 'Rahim Uddin', $this->admin
    );

    $result = app(ReportService::class)->otr('2026-02-01', '2026-03-31');

    assertMoneyEquals('3733.34', (string) pickValue($result, ['due', 'due_amount', 'total_due']));
    assertMoneyEquals('1866.67', (string) pickValue($result, ['collectedOnTime', 'collected_on_time']));
    expect(abs((float) pickValue($result, ['otrRatio', 'otr_ratio', 'ratio']) - 50.00))->toBeLessThan(0.01);
});

test('otr excludes a repayment once it is reversed', function (): void {
    $sheet = makeCollectionSheet($this->centre, '2026-02-01', 'Rahim Uddin');

    $repayment = app(RepaymentService::class)->record(
        $sheet, $this->loan->fresh(), '1866.67', '2026-02-01', 'Rahim Uddin', $this->admin
    );

    $result = app(ReportService::class)->otr('2026-02-01', '2026-03-31');
    assertMoneyEquals('1866.67', (string) pickValue($result, ['collectedOnTime', 'collected_on_time']));

    app(RepaymentService::class)->reverse($repayment->fresh(), $this->admin, 'Wrong member collected');

    $result = app(ReportService::class)->otr('2026-02-01', '2026-03-31');
    assertMoneyEquals('0.00', (string) pickValue($result, ['collectedOnTime', 'collected_on_time']));
    expect(abs((float) pickValue($result, ['otrRatio', 'otr_ratio', 'ratio']) - 0.00))->toBeLessThan(0.01);
});

test('officer performance judges on-time per instalment, not per period latest due date', function (): void {
    $otherBranch = makeBranch('JAS', 'Jashore');
    $centre = makeCentre($otherBranch);
    $member = makeMember($centre, ['full_name' => 'Karim Hossain']);

    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $this->admin
    );

    // Rahim pays instalment 1 (due 2026-02-01) on 2026-02-10: late
    // against its own due date, though before instalment 2's due date.
    $sheetOne = makeCollectionSheet($centre, '2026-02-10', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheetOne, $loan->fresh(), '1866.67', '2026-02-10', 'Rahim Uddin', $this->admin
    );

    // Fatema pays instalment 2 (due 2026-03-01) on its due date: on time.
    $sheetTwo = makeCollectionSheet($centre, '2026-03-01', 'Fatema Begum');
    app(RepaymentService::class)->record(
        $sheetTwo, $loan->fresh(), '1866.67', '2026-03-01', 'Fatema Begum', $this->admin
    );

    $rows = asList(app(BranchReportService::class)->officerPerformance(
        $otherBranch, '2026-02-01', '2026-03-31'
    ));

    $rahim = findOfficerRow($rows, 'Rahim Uddin');
    expect($rahim)->not->toBeNull();
    assertMoneyEquals('0.00', (string) pickValue($rahim, ['on_time_percent', 'onTimePercent', 'on_time_percentage', 'on_time_pct']));

    $fatema = findOfficerRow($rows, 'Fatema Begum');
    expect($fatema)->not->toBeNull();
    assertMoneyEquals('100.00', (string) pickValue($fatema, ['on_time_percent', 'onTimePercent', 'on_time_percentage', 'on_time_pct']));
});
