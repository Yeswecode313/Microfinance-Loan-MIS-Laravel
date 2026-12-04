<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\LoanService;
use App\Services\RepaymentService;
use App\Services\ReportService;
use Carbon\Carbon;

/*
 * Shared scenario (frozen at 2026-01-01 for disbursement, then read at
 * 2026-03-15): two loans of 10000.00, flat 2% over 6 months, total
 * 11200.00 each, first instalment 1866.67 due 2026-02-01.
 * Loan A: no repayments -> instalment 1 is 42 days overdue at 2026-03-15.
 * Loan B: 9333.33 repaid on 2026-02-01 (five instalments) -> only
 * instalment 2 is overdue, by 14 days, so it is NOT at risk over 30 days.
 * At-risk outstanding 11200.00 / total outstanding 13066.67 = 85.71%.
 * OTR for February 2026: due 3733.34 (one instalment per loan),
 * collected on time 1866.67 (loan B's February due, capped at the
 * amount due in the period) = 50.00%.
 */
beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $this->admin = User::factory()->create(['role' => 'admin']);
    $branch = makeBranch('DHA', 'Banani');
    $centre = makeCentre($branch);

    $memberA = makeMember($centre, ['full_name' => 'Rahim Uddin']);
    $memberB = makeMember($centre, ['full_name' => 'Karim Hossain']);

    $this->loanA = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $memberA,
        $this->admin
    );
    $this->loanB = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $memberB,
        $this->admin
    );

    $sheet = makeCollectionSheet($centre, '2026-02-01', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheet, $this->loanB->fresh(), '9333.33', '2026-02-01', 'Rahim Uddin', $this->admin
    );

    Carbon::setTestNow(Carbon::parse('2026-03-15'));
    app(LoanService::class)->refreshArrears();
});

test('par over thirty days counts only loans overdue by more than thirty days', function (): void {
    actingAsRole('admin');

    $result = app(ReportService::class)->par30();

    $ratio = pickValue($result, ['par30Ratio', 'par30_ratio', 'ratio']);
    expect($ratio)->not->toBeNull();
    expect(abs((float) $ratio - 85.71))->toBeLessThan(0.01);

    // The at-risk loan appears; the loan that is only 14 days overdue does not.
    $values = flattenValues($result);
    expect($values)->toContain($this->loanA->loan_no);
    expect($values)->not->toContain($this->loanB->loan_no);

    $atRisk = pickValue($result, ['atRiskOutstanding', 'at_risk_outstanding', 'par30Amount']);
    if ($atRisk !== null) {
        assertMoneyEquals('11200.00', (string) $atRisk);
    }

    // HTTP report page lists the at-risk loan.
    $this->get('/reports/par30')->assertOk()->assertSee($this->loanA->loan_no);
});

test('on-time recovery compares due amounts with on-time collections', function (): void {
    actingAsRole('admin');

    $result = app(ReportService::class)->otr('2026-02-01', '2026-02-28');

    $ratio = pickValue($result, ['otrRatio', 'otr_ratio', 'ratio']);
    expect($ratio)->not->toBeNull();
    expect(abs((float) $ratio - 50.00))->toBeLessThan(0.01);

    $due = pickValue($result, ['due', 'due_amount', 'total_due']);
    if ($due !== null) {
        assertMoneyEquals('3733.34', (string) $due);
    }

    $collected = pickValue($result, ['collectedOnTime', 'collected_on_time', 'on_time_collected']);
    if ($collected !== null) {
        assertMoneyEquals('1866.67', (string) $collected);
    }

    $this->get('/reports/otr?from=2026-02-01&to=2026-02-28')->assertOk();
});

test('outstanding report lists loans with totals', function (): void {
    actingAsRole('admin');

    $result = app(ReportService::class)->outstanding();

    $rows = pickValue($result, ['rows', 'loans']) ?? asList($result);
    expect($rows)->toHaveCount(2);

    $totals = pickValue($result, ['totals']);
    if (is_array($totals)) {
        assertMoneyEquals('13066.67', (string) pickValue($totals, ['total_outstanding', 'totalOutstanding', 'outstanding']));
    }

    $this->get('/reports/outstanding')->assertOk()
        ->assertSee($this->loanA->loan_no)
        ->assertSee($this->loanB->loan_no);
});

test('csv export returns the report rows', function (): void {
    actingAsRole('admin');

    $response = $this->get('/reports/outstanding?format=csv');

    $response->assertOk();
    expect($response->getContent())->toContain($this->loanA->loan_no);
    expect($response->getContent())->toContain($this->loanB->loan_no);

    $parResponse = $this->get('/reports/par30?format=csv');
    $parResponse->assertOk();
    expect($parResponse->getContent())->toContain($this->loanA->loan_no);
});
