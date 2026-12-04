<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\Carbon;

test('a field officer sees only their own branch members, loans and sheets', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $branchA = makeBranch('DHA', 'Banani');
    $branchB = makeBranch('JAS', 'Jashore');
    $centreA = makeCentre($branchA, ['name' => 'Banani Centre 1']);
    $centreB = makeCentre($branchB, ['name' => 'Jashore Centre 1']);

    $memberA = makeMember($centreA, ['full_name' => 'Rahim Uddin']);
    $memberB = makeMember($centreB, ['full_name' => 'Karim Hossain']);

    $admin = User::factory()->create(['role' => 'admin']);
    $loanA = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $memberA,
        $admin
    );
    $loanB = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $memberB,
        $admin
    );

    makeCollectionSheet($centreA, '2026-02-10', 'Rahim Uddin');
    makeCollectionSheet($centreB, '2026-02-10', 'Salma Akter');

    actingAsRole('field_officer', $branchA);

    // Members: own branch listed, other branch absent and not openable.
    $this->get('/members')->assertOk()
        ->assertSee('Rahim Uddin')
        ->assertDontSee('Karim Hossain');
    $this->get("/members/{$memberA->id}")->assertOk();
    expect($this->get("/members/{$memberB->id}")->status())->toBeIn([302, 403, 404]);

    // Loans: own branch listed, other branch loan number absent.
    $this->get('/loans')->assertOk()
        ->assertSee($loanA->loan_no)
        ->assertDontSee($loanB->loan_no);

    // Collection sheets: own branch officer listed, other branch absent.
    $this->get('/collection-sheets')->assertOk()
        ->assertSee('Rahim Uddin')
        ->assertDontSee('Salma Akter');
});

test('a viewer is read-only', function (): void {
    actingAsRole('viewer');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));

    // Reading is allowed.
    $this->get('/members')->assertOk();
    $this->get('/dashboard')->assertOk();

    // Creating is not.
    $this->post('/members', [
        'centre_id' => $centre->id,
        'full_name' => 'New Member',
        'member_no' => 'M-000099',
        'nid_no' => '9876543210',
        'phone' => '+8801912345678',
        'address' => 'Banani, Dhaka',
        'date_of_birth' => '1990-05-01',
        'guardian_name' => 'Abdul Karim',
    ])->assertForbidden();

    $this->post('/loans', [
        'member_id' => makeMember($centre)->id,
        'product_id' => makeLoanProduct()->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => '2026-01-01',
    ])->assertForbidden();

    $this->assertDatabaseCount('members', 1);
});

test('an auditor is read-only', function (): void {
    actingAsRole('auditor');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));

    $this->get('/members')->assertOk();
    $this->get('/reports/outstanding')->assertOk();
    $this->get('/ledger')->assertOk();

    $this->post('/members', [
        'centre_id' => $centre->id,
        'full_name' => 'New Member',
        'member_no' => 'M-000099',
        'nid_no' => '9876543210',
        'phone' => '+8801912345678',
        'address' => 'Banani, Dhaka',
        'date_of_birth' => '1990-05-01',
        'guardian_name' => 'Abdul Karim',
    ])->assertForbidden();
});

test('an admin can manage users and other roles cannot', function (): void {
    $branch = makeBranch('DHA', 'Banani');

    actingAsRole('admin');
    $this->get('/users')->assertOk();

    $this->post('/users', [
        'name' => 'Branch Manager One',
        'email' => 'manager@mis.demo',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'branch_manager',
        'branch_id' => $branch->id,
    ])->assertRedirect();

    $this->assertDatabaseHas('users', [
        'email' => 'manager@mis.demo',
        'role' => 'branch_manager',
        'branch_id' => $branch->id,
    ]);

    actingAsRole('branch_manager', $branch);
    $this->get('/users')->assertForbidden();
});
