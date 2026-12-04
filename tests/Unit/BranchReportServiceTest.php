<?php

declare(strict_types=1);

use App\Models\BranchTarget;
use App\Models\User;
use App\Services\BranchReportService;
use App\Services\RepaymentService;
use App\Services\SavingsService;
use Carbon\Carbon;

/*
 * Shared scenario (built fresh for every test, frozen at 2026-02-10):
 * Banani (DHA) disburses one loan of 50000.00 (flat 2%, 6 months,
 * total interest 6000.00), collects one repayment of 10000.00 the same
 * day, takes one savings deposit of 5000.00, and enrols one member.
 * Monthly targets for 2026-02: disbursement 100000.00, collection
 * 20000.00, new members 10, savings 10000.00.
 */
beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-02-10'));

    $this->branch = makeBranch('DHA', 'Banani');
    $this->otherBranch = makeBranch('JAS', 'Jashore');
    $this->thirdBranch = makeBranch('CTG', 'Chattogram');
    $this->centre = makeCentre($this->branch);
    $this->member = makeMember($this->centre, ['full_name' => 'Rahim Uddin']);
    $this->admin = User::factory()->create(['role' => 'admin']);

    $this->loan = disburseLoan(
        ['principal' => '50000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $this->member,
        $this->admin
    );

    $sheet = makeCollectionSheet($this->centre, '2026-02-10', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheet,
        $this->loan->fresh(),
        '10000.00',
        '2026-02-10',
        'Rahim Uddin',
        $this->admin
    );

    $account = app(SavingsService::class)->openAccount($this->member, 'general', $this->admin);
    app(SavingsService::class)->deposit($account, '5000.00', '2026-02-10', $this->admin);

    BranchTarget::factory()->create([
        'branch_id' => $this->branch->id,
        'period' => '2026-02',
        'target_disbursement' => '100000.00',
        'target_collection' => '20000.00',
        'target_new_members' => 10,
        'target_savings' => '10000.00',
    ]);
});

test('daily consolidation totals match the seeded activity', function (): void {
    $result = app(BranchReportService::class)->dailyConsolidation(Carbon::parse('2026-02-10'));
    $rows = asList($result);

    // One row per branch.
    expect($rows)->toHaveCount(3);

    $banani = findBranchRow($rows, 'DHA');
    expect($banani)->not->toBeNull();

    assertMoneyEquals('50000.00', (string) pickValue($banani, ['disbursed_amount', 'disbursement_amount']));
    expect((int) pickValue($banani, ['disbursed_count', 'disbursement_count']))->toBe(1);
    assertMoneyEquals('10000.00', (string) pickValue($banani, ['collected_amount', 'collection_amount']));
    expect((int) pickValue($banani, ['collected_count', 'collection_count']))->toBe(1);
    assertMoneyEquals('5000.00', (string) pickValue($banani, ['savings_deposits', 'savings_deposit_amount']));
    assertMoneyEquals('0.00', (string) pickValue($banani, ['savings_withdrawals', 'savings_withdrawal_amount']));
    expect((int) pickValue($banani, ['new_members', 'new_member_count']))->toBe(1);
    expect((int) pickValue($banani, ['active_loans', 'active_loan_count']))->toBe(1);
    // Outstanding = 50000.00 + 6000.00 interest - 10000.00 collected.
    assertMoneyEquals('46000.00', (string) pickValue($banani, ['outstanding', 'total_outstanding']));

    // A branch with no activity on the day reports zeros.
    $jashore = findBranchRow($rows, 'JAS');
    expect($jashore)->not->toBeNull();
    assertMoneyEquals('0.00', (string) pickValue($jashore, ['disbursed_amount', 'disbursement_amount']));
    assertMoneyEquals('0.00', (string) pickValue($jashore, ['collected_amount', 'collection_amount']));
    expect((int) pickValue($jashore, ['new_members', 'new_member_count']))->toBe(0);
});

test('monthly consolidation totals match the seeded activity', function (): void {
    $result = app(BranchReportService::class)->monthlyConsolidation($this->branch, '2026-02');
    $row = asRow($result);

    assertMoneyEquals('50000.00', (string) pickValue($row, ['disbursed_amount', 'disbursement_amount']));
    assertMoneyEquals('10000.00', (string) pickValue($row, ['collected_amount', 'collection_amount']));
    assertMoneyEquals('5000.00', (string) pickValue($row, ['savings_deposits', 'savings_deposit_amount']));
    expect((int) pickValue($row, ['new_members', 'new_member_count']))->toBe(1);
    assertMoneyEquals('46000.00', (string) pickValue($row, ['outstanding', 'total_outstanding']));
});

test('target versus achievement percentages are correct', function (): void {
    $result = app(BranchReportService::class)->targetVsAchievement($this->branch, '2026-02');

    $achievement = pickValue($result, ['achievement', 'percentages', 'achievement_percent']);

    if (is_array($achievement)) {
        // 50000 / 100000, 10000 / 20000, 1 / 10, 5000 / 10000.
        assertMoneyEquals('50.00', (string) pickValue($achievement, ['disbursement', 'disbursement_percent']));
        assertMoneyEquals('50.00', (string) pickValue($achievement, ['collection', 'collection_percent']));
        assertMoneyEquals('10.00', (string) pickValue($achievement, ['new_members', 'new_members_percent']));
        assertMoneyEquals('50.00', (string) pickValue($achievement, ['savings', 'savings_percent']));
    } else {
        // Fallback when the service nests the percentages differently:
        // the computed percentages must still appear in the payload.
        $values = flattenValues($result);
        expect($values)->toContain('50.00');
        expect($values)->toContain('10.00');
    }

    expect(flattenValues($result))->toContain('2026-02');
});

test('zero target with zero actual reports zero percent', function (): void {
    BranchTarget::factory()->create([
        'branch_id' => $this->thirdBranch->id,
        'period' => '2026-02',
        'target_disbursement' => '0.00',
        'target_collection' => '0.00',
        'target_new_members' => 0,
        'target_savings' => '0.00',
    ]);

    $result = app(BranchReportService::class)->targetVsAchievement($this->thirdBranch, '2026-02');

    $achievement = pickValue($result, ['achievement', 'percentages', 'achievement_percent']);

    if (is_array($achievement)) {
        assertMoneyEquals('0.00', (string) pickValue($achievement, ['disbursement', 'disbursement_percent']));
        assertMoneyEquals('0.00', (string) pickValue($achievement, ['collection', 'collection_percent']));
        assertMoneyEquals('0.00', (string) pickValue($achievement, ['new_members', 'new_members_percent']));
        assertMoneyEquals('0.00', (string) pickValue($achievement, ['savings', 'savings_percent']));
    } else {
        expect(flattenValues($result))->toContain('0.00');
    }
});

test('exceeding a target reports more than one hundred percent', function (): void {
    // Actual collection is 10000.00 against a 5000.00 target: 200.00%.
    BranchTarget::where('branch_id', $this->branch->id)
        ->where('period', '2026-02')
        ->update(['target_collection' => '5000.00']);

    $result = app(BranchReportService::class)->targetVsAchievement($this->branch, '2026-02');

    $achievement = pickValue($result, ['achievement', 'percentages', 'achievement_percent']);

    if (is_array($achievement)) {
        assertMoneyEquals('200.00', (string) pickValue($achievement, ['collection', 'collection_percent']));
    } else {
        expect(flattenValues($result))->toContain('200.00');
    }
});

test('officer performance aggregates per collector with on-time percentage', function (): void {
    // Isolated scenario on the Jashore branch so the shared Banani
    // activity cannot leak into the figures.
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $centre = makeCentre($this->otherBranch);
    $member = makeMember($centre, ['full_name' => 'Karim Hossain']);

    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $this->admin
    );

    // Instalment 1 (1866.67) is due 2026-02-01; paid early by Rahim Uddin.
    $sheetOne = makeCollectionSheet($centre, '2026-01-28', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheetOne, $loan->fresh(), '1866.67', '2026-01-28', 'Rahim Uddin', $this->admin
    );

    // Instalment 2 (1866.67) is due 2026-03-01; paid late by Fatema Begum.
    $sheetTwo = makeCollectionSheet($centre, '2026-03-05', 'Fatema Begum');
    app(RepaymentService::class)->record(
        $sheetTwo, $loan->fresh(), '1866.67', '2026-03-05', 'Fatema Begum', $this->admin
    );

    $result = app(BranchReportService::class)->officerPerformance(
        $this->otherBranch, '2026-01-01', '2026-03-31'
    );
    $rows = asList($result);

    $rahim = findOfficerRow($rows, 'Rahim Uddin');
    expect($rahim)->not->toBeNull();
    expect((int) pickValue($rahim, ['repayments_count', 'repayment_count']))->toBe(1);
    expect((int) pickValue($rahim, ['sheets_handled', 'sheet_count']))->toBe(1);
    assertMoneyEquals('1866.67', (string) pickValue($rahim, ['amount_collected', 'collected_amount', 'amount']));
    assertMoneyEquals('100.00', (string) pickValue($rahim, ['on_time_percent', 'onTimePercent', 'on_time_percentage', 'on_time_pct']));

    $fatema = findOfficerRow($rows, 'Fatema Begum');
    expect($fatema)->not->toBeNull();
    expect((int) pickValue($fatema, ['repayments_count', 'repayment_count']))->toBe(1);
    assertMoneyEquals('1866.67', (string) pickValue($fatema, ['amount_collected', 'collected_amount', 'amount']));
    assertMoneyEquals('0.00', (string) pickValue($fatema, ['on_time_percent', 'onTimePercent', 'on_time_percentage', 'on_time_pct']));
});

test('head office summary totals across all branches', function (): void {
    $result = app(BranchReportService::class)->headOfficeSummary('2026-02-01', '2026-02-28');

    $values = flattenValues($result);

    // The Banani figures must appear in the consolidated summary.
    expect($values)->toContain('50000.00');
    expect($values)->toContain('10000.00');
    expect($values)->toContain('DHA');
});
