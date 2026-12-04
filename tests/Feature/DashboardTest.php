<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;

test('dashboard loads with figures for an authenticated user', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $admin = User::factory()->create(['role' => 'admin']);
    $member = makeMember(makeCentre(makeBranch('DHA', 'Banani')));
    disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    // Service level: total outstanding of 11200.00 appears in the payload.
    $dashboard = app(ReportService::class)->dashboard();
    expect(flattenValues($dashboard))->toContain('11200.00');

    actingAsRole('admin');
    $this->get('/dashboard')->assertOk()->assertSee('Dashboard');
});

test('guests are redirected to login from the dashboard', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
});
