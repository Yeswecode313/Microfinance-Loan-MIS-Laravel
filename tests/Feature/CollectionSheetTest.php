<?php

declare(strict_types=1);

use App\Models\Repayment;
use App\Services\RepaymentService;
use Carbon\Carbon;

test('a collection sheet moves from draft to final to posted', function (): void {
    actingAsRole('admin');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));
    $sheet = makeCollectionSheet($centre, '2026-02-10', 'Rahim Uddin');

    expect($sheet->status)->toBe('draft');

    $this->post("/collection-sheets/{$sheet->id}/finalize")->assertRedirect();
    expect($sheet->fresh()->status)->toBe('final');

    $this->post("/collection-sheets/{$sheet->id}/post")->assertRedirect();
    $sheet->refresh();
    expect($sheet->status)->toBe('posted');
    expect($sheet->posted_at)->not->toBeNull();
    expect($sheet->posted_by)->not->toBeNull();
});

test('a posted sheet rejects new repayments', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $admin = actingAsRole('admin');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));
    $member = makeMember($centre);
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    $sheet = makeCollectionSheet($centre, '2026-02-10', 'Rahim Uddin');
    $this->post("/collection-sheets/{$sheet->id}/finalize")->assertRedirect();
    $this->post("/collection-sheets/{$sheet->id}/post")->assertRedirect();
    expect($sheet->fresh()->status)->toBe('posted');

    $response = $this->post("/collection-sheets/{$sheet->id}/repayments", [
        'loan_id' => $loan->id,
        'amount' => '1000.00',
        'payment_date' => '2026-02-10',
        'collected_by' => 'Rahim Uddin',
    ]);

    expect($response->status())->toBeIn([302, 403, 422]);
    if ($response->status() === 302) {
        $response->assertSessionHasErrors();
    }

    $this->assertDatabaseCount('repayments', 0);
    assertMoneyEquals('11200.00', totalOutstanding($loan->fresh()));
});

test('reversing a repayment after posting restores the outstanding balance', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $admin = actingAsRole('admin');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));
    $member = makeMember($centre);
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    $sheet = makeCollectionSheet($centre, '2026-02-10', 'Rahim Uddin');
    $repayment = app(RepaymentService::class)->record(
        $sheet, $loan->fresh(), '2000.00', '2026-02-10', 'Rahim Uddin', $admin
    );

    assertMoneyEquals('9200.00', totalOutstanding($loan->fresh()));

    $this->post("/collection-sheets/{$sheet->id}/finalize")->assertRedirect();
    $this->post("/collection-sheets/{$sheet->id}/post")->assertRedirect();

    // Reversal is allowed even though the sheet is posted.
    $this->post("/repayments/{$repayment->id}/reverse", [
        'reason' => 'Collection recorded against the wrong member record',
        'reversal_reason' => 'Collection recorded against the wrong member record',
    ])->assertRedirect();

    $repayment->refresh();
    expect($repayment->reversed_at)->not->toBeNull();

    $loan->refresh();
    assertMoneyEquals('11200.00', totalOutstanding($loan), 'Outstanding must be fully restored by the reversal.');

    // The reversal is a new repayment row linked to the original.
    $this->assertDatabaseHas('repayments', [
        'reversal_of_id' => $repayment->id,
    ]);
    $reversalRow = Repayment::where('reversal_of_id', $repayment->id)->firstOrFail();
    assertMoneyEquals('-2000.00', $reversalRow->amount);
});

test('receipt numbers are sequential per branch across sheets', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-02-11'));

    $admin = actingAsRole('admin');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));
    $member = makeMember($centre);
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    $sheetOne = makeCollectionSheet($centre, '2026-02-10', 'Rahim Uddin');
    $sheetTwo = makeCollectionSheet($centre, '2026-02-11', 'Rahim Uddin');

    $this->post("/collection-sheets/{$sheetOne->id}/repayments", [
        'loan_id' => $loan->id,
        'amount' => '1000.00',
        'payment_date' => '2026-02-10',
        'collected_by' => 'Rahim Uddin',
    ])->assertRedirect();

    $this->post("/collection-sheets/{$sheetTwo->id}/repayments", [
        'loan_id' => $loan->id,
        'amount' => '1000.00',
        'payment_date' => '2026-02-11',
        'collected_by' => 'Rahim Uddin',
    ])->assertRedirect();

    $receipts = Repayment::orderBy('id')->pluck('receipt_no')->all();
    expect($receipts)->toBe(['DHA-000001', 'DHA-000002']);
});
