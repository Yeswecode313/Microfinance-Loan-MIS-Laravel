<?php

declare(strict_types=1);

use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

test('a loan moves from application to closure through repayments', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-15'));

    $admin = actingAsRole('admin');
    $branch = makeBranch('DHA', 'Banani');
    $centre = makeCentre($branch);
    $member = makeMember($centre, ['full_name' => 'Rahim Uddin']);
    $product = makeLoanProduct(['interest_rate' => '2.00', 'interest_method' => 'flat']);

    // Apply.
    $this->post('/loans', [
        'member_id' => $member->id,
        'product_id' => $product->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => '2026-01-01',
    ])->assertRedirect();

    $loan = Loan::latest('id')->firstOrFail();
    expect($loan->status)->toBe('applied');

    // Approve: rate and method freeze at the product values.
    $this->post("/loans/{$loan->id}/approve")->assertRedirect();
    $loan->refresh();
    expect($loan->status)->toBe('approved');
    assertMoneyEquals('2.00', $loan->interest_rate);
    expect($loan->interest_method)->toBe('flat');
    expect($loan->approved_by)->toBe($admin->id);
    expect($loan->approved_at)->not->toBeNull();

    // Disburse: schedule generated, loan active, outstanding set.
    $this->post("/loans/{$loan->id}/disburse")->assertRedirect();
    $loan->refresh();
    expect($loan->status)->toBe('active');
    expect($loan->disbursement_date)->not->toBeNull();
    expect($loan->schedules()->count())->toBe(6);
    assertMoneyEquals('10000.00', $loan->outstanding_principal);
    assertMoneyEquals('1200.00', $loan->outstanding_interest);

    $scheduleTotal = '0.00';
    foreach ($loan->schedules()->get() as $row) {
        $scheduleTotal = bcadd($scheduleTotal, (string) $row->total_due, 2);
    }
    assertMoneyEquals('11200.00', $scheduleTotal);

    // Repay the whole outstanding balance on one collection sheet.
    $this->post('/collection-sheets', [
        'centre_id' => $centre->id,
        'collection_date' => '2026-01-15',
        'prepared_by' => 'Rahim Uddin',
    ])->assertRedirect();

    $sheetId = \App\Models\CollectionSheet::latest('id')->firstOrFail()->id;

    $this->post("/collection-sheets/{$sheetId}/repayments", [
        'loan_id' => $loan->id,
        'amount' => '11200.00',
        'payment_date' => '2026-01-15',
        'collected_by' => 'Rahim Uddin',
    ])->assertRedirect();

    $loan->refresh();
    expect($loan->status)->toBe('closed');
    expect($loan->closed_at)->not->toBeNull();
    assertMoneyEquals('0.00', $loan->outstanding_principal);
    assertMoneyEquals('0.00', $loan->outstanding_interest);

    // The repayment carries the first receipt number for the branch.
    $repayment = \App\Models\Repayment::where('loan_id', $loan->id)->firstOrFail();
    expect($repayment->receipt_no)->toBe('DHA-000001');
});

test('approving a loan from the wrong state is rejected', function (): void {
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat']
    );
    $admin = actingAsRole('admin');

    // Service level: approve() only accepts 'applied'.
    try {
        app(LoanService::class)->approve($loan->fresh(), $admin);
        $this->fail('Approving an active loan must be rejected.');
    } catch (ValidationException|DomainException $e) {
        expect($e->getMessage())->not->toBe('');
    }

    // HTTP level: the loan stays active and unchanged.
    $response = $this->post("/loans/{$loan->id}/approve");
    expect($response->status())->toBeIn([302, 422]);
    if ($response->status() === 302) {
        $response->assertSessionHasErrors();
    }
    expect($loan->fresh()->status)->toBe('active');
});

test('disbursing generates a locked schedule', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $admin = actingAsRole('admin');
    $member = makeMember(makeCentre(makeBranch('DHA', 'Banani')));
    $product = makeLoanProduct(['interest_rate' => '2.00', 'interest_method' => 'flat']);

    $loan = app(LoanService::class)->apply([
        'member_id' => $member->id,
        'product_id' => $product->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => '2026-01-01',
    ], $admin);
    app(LoanService::class)->approve($loan, $admin);

    $this->post("/loans/{$loan->id}/disburse")->assertRedirect();

    $loan->refresh();
    $schedule = $loan->schedules()->orderBy('installment_no')->get();
    expect($schedule)->toHaveCount(6);
    expect($schedule[0]->due_date->toDateString())->toBe('2026-02-01');
    expect($schedule[0]->status)->toBe('pending');

    $total = '0.00';
    foreach ($schedule as $row) {
        $total = bcadd($total, (string) $row->total_due, 2);
    }
    assertMoneyEquals('11200.00', $total);
});

test('only an admin can write off a loan', function (): void {
    $branch = makeBranch('DHA', 'Banani');
    $member = makeMember(makeCentre($branch));
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member
    );

    actingAsRole('branch_manager', $branch);
    $this->post("/loans/{$loan->id}/write-off", [
        'reason' => 'Unrecoverable after sustained follow-up',
        'write_off_reason' => 'Unrecoverable after sustained follow-up',
    ])->assertForbidden();
    expect($loan->fresh()->status)->not->toBe('written_off');

    actingAsRole('admin');
    $this->post("/loans/{$loan->id}/write-off", [
        'reason' => 'Unrecoverable after sustained follow-up',
        'write_off_reason' => 'Unrecoverable after sustained follow-up',
    ])->assertRedirect();

    $loan->refresh();
    expect($loan->status)->toBe('written_off');
    expect($loan->write_off_reason)->toBe('Unrecoverable after sustained follow-up');
    expect($loan->write_off_by)->not->toBeNull();
});

test('editing a product never rewrites a disbursed loan schedule', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $admin = actingAsRole('admin');
    $member = makeMember(makeCentre(makeBranch('DHA', 'Banani')));
    $product = makeLoanProduct(['interest_rate' => '2.00', 'interest_method' => 'flat']);
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    // The product on the loan is the one just used, so re-point the
    // disbursed loan at it explicitly for this scenario.
    $loan->update(['product_id' => $product->id]);

    $scheduleBefore = $loan->schedules()->orderBy('installment_no')
        ->pluck('total_due')->map(fn ($v) => (string) $v)->all();

    $this->put("/loan-products/{$product->id}", [
        'name' => $product->name,
        'code' => $product->code,
        'interest_rate' => '5.00',
        'interest_method' => 'declining',
        'min_term_months' => 1,
        'max_term_months' => 24,
        'min_amount' => '1000.00',
        'max_amount' => '500000.00',
        'active' => true,
    ])->assertRedirect();

    $loan->refresh();
    assertMoneyEquals('2.00', $loan->interest_rate, 'The loan keeps its frozen rate.');
    expect($loan->interest_method)->toBe('flat');

    $scheduleAfter = $loan->schedules()->orderBy('installment_no')
        ->pluck('total_due')->map(fn ($v) => (string) $v)->all();
    expect($scheduleAfter)->toEqual($scheduleBefore);

    // Regenerating from the frozen values gives the same rows.
    $regenerated = app(\App\Services\ScheduleService::class)->generate($loan);
    $regeneratedTotals = array_map(fn ($row) => (string) $row['total_due'], $regenerated);
    expect($regeneratedTotals)->toEqual($scheduleBefore);
});
