<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/*
 * Branch isolation (FIX 1): a branch-restricted user (field officer)
 * must never read or write another branch's data, however they reach
 * it — direct URL, report filter, export, or a forged form field.
 *
 * Every test below is a negative authorisation test: the action must
 * fail with 403 (or 422 for a forged form field) and leave the
 * database untouched.
 */

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $this->branchA = makeBranch('DHA', 'Banani');
    $this->branchB = makeBranch('JAS', 'Jashore');
    $this->centreA = makeCentre($this->branchA, ['name' => 'Banani Centre 1']);
    $this->centreB = makeCentre($this->branchB, ['name' => 'Jashore Centre 1']);

    $this->memberA = makeMember($this->centreA, ['full_name' => 'Rahim Uddin']);
    $this->memberB = makeMember($this->centreB, ['full_name' => 'Karim Hossain']);

    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->loanA = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $this->memberA,
        $this->admin
    );
    $this->loanB = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $this->memberB,
        $this->admin
    );

    Carbon::setTestNow(Carbon::parse('2026-03-15'));
    app(LoanService::class)->refreshArrears();
});

test('a field officer is denied every head-office route by direct URL', function (): void {
    actingAsRole('field_officer', $this->branchA);

    $this->get('/head-office')->assertForbidden();
    $this->get("/head-office/branch/{$this->branchB->id}")->assertForbidden();
    $this->get('/head-office/consolidated')->assertForbidden();
    $this->get('/head-office/consolidated?format=csv')->assertForbidden();

    // Even their own branch's head-office report is head-office only.
    $this->get("/head-office/branch/{$this->branchA->id}")->assertForbidden();
});

test('auditor and viewer are denied head-office routes', function (): void {
    actingAsRole('auditor');
    $this->get('/head-office')->assertForbidden();
    $this->get('/head-office/consolidated')->assertForbidden();

    actingAsRole('viewer');
    $this->get('/head-office')->assertForbidden();
    $this->get("/head-office/branch/{$this->branchA->id}")->assertForbidden();
});

test('admin and branch manager can still open head-office routes', function (): void {
    actingAsRole('admin');
    $this->get('/head-office')->assertOk();

    actingAsRole('branch_manager', $this->branchA);
    $this->get('/head-office')->assertOk();
    $this->get("/head-office/branch/{$this->branchA->id}")->assertOk();
});

test('a field officer requesting another branch by direct URL gets 403', function (): void {
    actingAsRole('field_officer', $this->branchA);

    // Member profile, branch report page and report filters alike.
    $this->get("/members/{$this->memberB->id}")->assertForbidden();
    $this->get("/members/{$this->memberB->id}/profile")->assertForbidden();
    $this->get("/loans/{$this->loanB->id}")->assertForbidden();
    $this->get("/reports/outstanding?branch_id={$this->branchB->id}")->assertForbidden();
    $this->get("/reports/outstanding?centre_id={$this->centreB->id}")->assertForbidden();
    $this->get("/reports/outstanding?format=csv&branch_id={$this->branchB->id}")->assertForbidden();
});

test('reports are clamped to the field officer own branch', function (): void {
    actingAsRole('field_officer', $this->branchA);

    // Outstanding: own loan listed, other branch's loan absent —
    // with no filter at all, so clamping (not just rejection) works.
    $this->get('/reports/outstanding')->assertOk()
        ->assertSee($this->loanA->loan_no)
        ->assertDontSee($this->loanB->loan_no);

    // PAR>30: both loans are >30 days overdue (frozen at 2026-03-15),
    // but the officer only sees their own branch's at-risk loan.
    $this->get('/reports/par30')->assertOk()
        ->assertSee($this->loanA->loan_no)
        ->assertDontSee($this->loanB->loan_no);

    // CSV export is scoped the same way.
    $response = $this->get('/reports/outstanding?format=csv');
    $response->assertOk();
    expect($response->getContent())->toContain($this->loanA->loan_no);
    expect($response->getContent())->not->toContain($this->loanB->loan_no);

    // Disbursements in the disbursement month: own branch only.
    $this->get('/reports/disbursements?from=2026-01-01&to=2026-01-31')->assertOk()
        ->assertSee($this->loanA->loan_no)
        ->assertDontSee($this->loanB->loan_no);
});

test('an admin still sees every branch in the reports', function (): void {
    actingAsRole('admin');

    $this->get('/reports/outstanding')->assertOk()
        ->assertSee($this->loanA->loan_no)
        ->assertSee($this->loanB->loan_no);

    $this->get("/reports/outstanding?branch_id={$this->branchB->id}")->assertOk()
        ->assertSee($this->loanB->loan_no)
        ->assertDontSee($this->loanA->loan_no);
});

test('a field officer cannot admit a member into another branch centre', function (): void {
    actingAsRole('field_officer', $this->branchA);

    $this->post('/members', [
        'centre_id' => $this->centreB->id,
        'full_name' => 'Intruder Member',
        'member_no' => 'M-000099',
        'nid_no' => '9876543210',
        'phone' => '+8801912345678',
        'address' => 'Jashore',
        'date_of_birth' => '1990-05-01',
        'guardian_name' => 'Abdul Karim',
        'status' => 'active',
    ])->assertSessionHasErrors('centre_id');

    $this->assertDatabaseMissing('members', ['full_name' => 'Intruder Member']);

    // Own branch still works.
    $this->post('/members', [
        'centre_id' => $this->centreA->id,
        'full_name' => 'Legit Member',
        'member_no' => 'M-000100',
        'nid_no' => '1234567890',
        'phone' => '+8801912345679',
        'address' => 'Banani, Dhaka',
        'date_of_birth' => '1990-05-01',
        'guardian_name' => 'Abdul Karim',
        'status' => 'active',
    ])->assertRedirect();
    $this->assertDatabaseHas('members', ['full_name' => 'Legit Member']);
});

test('a field officer cannot apply for a loan for another branch member', function (): void {
    actingAsRole('field_officer', $this->branchA);

    $this->post('/loans', [
        'member_id' => $this->memberB->id,
        'product_id' => makeLoanProduct()->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => '2026-03-15',
    ])->assertSessionHasErrors('member_id');

    $this->assertDatabaseCount('loans', 2);

    // The service layer enforces the same rule when the HTTP layer
    // is bypassed.
    $officer = User::factory()->create(['role' => 'field_officer', 'branch_id' => $this->branchA->id]);
    $product = makeLoanProduct();

    expect(fn () => app(LoanService::class)->apply([
        'member_id' => $this->memberB->id,
        'product_id' => $product->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => '2026-03-15',
    ], $officer))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('loans', 2);

    // Own branch still works through the service.
    $loan = app(LoanService::class)->apply([
        'member_id' => $this->memberA->id,
        'product_id' => $product->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => '2026-03-15',
    ], $officer);
    expect($loan->member_id)->toBe($this->memberA->id);
});

test('a field officer cannot create a collection sheet for another branch centre', function (): void {
    actingAsRole('field_officer', $this->branchA);

    $this->post('/collection-sheets', [
        'centre_id' => $this->centreB->id,
        'collection_date' => '2026-03-15',
        'prepared_by' => 'Rahim Uddin',
    ])->assertSessionHasErrors('centre_id');

    $this->assertDatabaseCount('collection_sheets', 0);

    // Own branch still works.
    $this->post('/collection-sheets', [
        'centre_id' => $this->centreA->id,
        'collection_date' => '2026-03-15',
        'prepared_by' => 'Rahim Uddin',
    ])->assertRedirect();
    $this->assertDatabaseCount('collection_sheets', 1);
});

test('write-off by a non-admin fails with 403', function (): void {
    // Branch manager: senior, but write-off is admin only.
    actingAsRole('branch_manager', $this->branchA);
    $this->post("/loans/{$this->loanA->id}/write-off", [
        'write_off_reason' => 'Unrecoverable',
    ])->assertForbidden();

    // Field officer of the loan's own branch: still forbidden.
    actingAsRole('field_officer', $this->branchA);
    $this->post("/loans/{$this->loanA->id}/write-off", [
        'write_off_reason' => 'Unrecoverable',
    ])->assertForbidden();

    // Auditor: read-only, forbidden.
    actingAsRole('auditor');
    $this->post("/loans/{$this->loanA->id}/write-off", [
        'write_off_reason' => 'Unrecoverable',
    ])->assertForbidden();

    expect($this->loanA->fresh()->status)->not->toBe('written_off');

    // Admin can write off.
    actingAsRole('admin');
    $this->post("/loans/{$this->loanA->id}/write-off", [
        'write_off_reason' => 'Unrecoverable',
    ])->assertRedirect();
    expect($this->loanA->fresh()->status)->toBe('written_off');
});
