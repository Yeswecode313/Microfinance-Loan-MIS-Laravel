<?php

declare(strict_types=1);

use Carbon\Carbon;

/*
 * PAR>30 report rows must show the real outstanding amount and the
 * overdue-days count. Regression: the view read keys the service never
 * returned (outstanding / overdue_days), so every row showed blank days
 * and BDT 0.00 outstanding while the dashboard total was correct.
 */

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $this->admin = actingAsRole('admin');
    $branch = makeBranch('DHA', 'Banani');
    $centre = makeCentre($branch);
    $member = makeMember($centre);

    $this->loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $this->admin
    );
});

test('par30 report shows outstanding amount and overdue days', function (): void {
    // Instalment 1 due 2026-02-01; by 2026-04-15 it is 73 days overdue
    // and instalment 2 (due 2026-03-01) is 45 days overdue. Nothing paid.
    Carbon::setTestNow(Carbon::parse('2026-04-15'));

    $response = $this->actingAs($this->admin)->get('/reports/par30');

    $response->assertOk();
    $response->assertSee($this->loan->loan_no);
    // Outstanding is the full 11200.00 (10000 principal + 1200 interest).
    $response->assertSee('11,200.00');
    // Overdue days count from the earliest missed due date (2026-02-01).
    // Assert the exact cell value: the sign matters (a negative count
    // would still contain the digits "73").
    $response->assertSee('>73<', false);
    $response->assertDontSee('-73');
});

test('par30 csv export includes the overdue days column', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-04-15'));

    $response = $this->actingAs($this->admin)->get('/reports/par30?format=csv');

    $response->assertOk();
    $response->assertSee('Overdue Days');
    $response->assertSee('11200');
});
