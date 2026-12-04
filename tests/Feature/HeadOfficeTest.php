<?php

declare(strict_types=1);

use App\Models\BranchTarget;
use App\Models\User;
use Carbon\Carbon;

test('head office dashboard loads for admin and branch manager', function (): void {
    $branch = makeBranch('DHA', 'Banani');

    actingAsRole('admin');
    $this->get('/head-office')->assertOk()->assertSee('Banani');

    actingAsRole('branch_manager', $branch);
    $this->get('/head-office')->assertOk()->assertSee('Banani');
});

test('consolidated export returns a file with branch rows', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-02-10'));

    $admin = User::factory()->create(['role' => 'admin']);
    $branch = makeBranch('DHA', 'Banani');
    $member = makeMember(makeCentre($branch));
    disburseLoan(
        ['principal' => '50000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    actingAsRole('admin');

    $this->get('/head-office/consolidated')->assertOk()->assertSee('Banani');

    $response = $this->get('/head-office/consolidated?format=csv');
    $response->assertOk();
    expect($response->getContent())->toContain('DHA');
});

test('branch report page shows targets versus achievement', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-02-10'));

    $admin = User::factory()->create(['role' => 'admin']);
    $branch = makeBranch('DHA', 'Banani');
    $member = makeMember(makeCentre($branch));
    disburseLoan(
        ['principal' => '50000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    BranchTarget::factory()->create([
        'branch_id' => $branch->id,
        'period' => '2026-02',
        'target_disbursement' => '100000.00',
        'target_collection' => '20000.00',
        'target_new_members' => 10,
        'target_savings' => '10000.00',
    ]);

    actingAsRole('admin');

    $this->get("/head-office/branch/{$branch->id}?period=2026-02")
        ->assertOk()
        ->assertSee('Banani')
        ->assertSee('2026-02');
});
