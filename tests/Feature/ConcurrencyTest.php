<?php

declare(strict_types=1);

use App\Services\RepaymentService;
use App\Services\SavingsService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/*
 * Concurrency (FIX 3).
 *
 * SQLite serialises writers at the database level, so a true parallel
 * race cannot be demonstrated in this suite — and on SQLite
 * lockForUpdate() compiles to no SQL at all (see
 * SQLiteGrammar::compileLock). The lock matters on MySQL/Postgres,
 * where it serialises concurrent transactions on the same row.
 *
 * What CAN be proven here is the other half of the fix: the services
 * must re-read the row inside the transaction instead of trusting the
 * model instance the caller passed in. Every test below hands the
 * service a deliberately STALE model (in-memory balances from before
 * an earlier call) and asserts the service still acts on the fresh
 * database row. Before this fix each of these tests failed — the
 * stale in-memory balance was used for the check and the new balance.
 */
beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $this->admin = actingAsRole('admin');
    $this->branch = makeBranch('DHA', 'Banani');
    $this->centre = makeCentre($this->branch);
    $this->member = makeMember($this->centre);
});

test('withdrawing the full balance twice in a row fails the second time', function (): void {
    $service = app(SavingsService::class);
    $account = $service->openAccount($this->member, 'general', $this->admin);

    $service->deposit($account, '3000.00', '2026-02-10', $this->admin);

    // $account is stale now: its in-memory balance is still 0.00
    // (the service re-reads inside the transaction and no longer
    // mutates the caller's instance). The first withdrawal must
    // still succeed because the fresh row holds 3000.00.
    $service->withdraw($account, '3000.00', '2026-02-12', $this->admin);
    assertMoneyEquals('0.00', $account->fresh()->balance);

    // Second full-balance withdrawal, same stale object: before the
    // fix the pre-transaction check read the stale 3000.00 balance
    // and the withdrawal went through, driving the balance negative.
    expect(fn () => $service->withdraw($account, '3000.00', '2026-02-13', $this->admin))
        ->toThrow(ValidationException::class, 'exceeds the available balance');

    assertMoneyEquals('0.00', $account->fresh()->balance, 'Balance must stay 0.00 after the rejected second withdrawal.');
    expect($account->fresh()->transactions()->count())->toBe(2);
});

test('a deposit computes the new balance from the fresh row, not a stale model', function (): void {
    $service = app(SavingsService::class);
    $account = $service->openAccount($this->member, 'general', $this->admin);

    $service->deposit($account, '5000.00', '2026-02-10', $this->admin);

    // $account still says 0.00 in memory. Before the fix the second
    // deposit computed 0.00 + 2000.00 and overwrote the 5000.00.
    $second = $service->deposit($account, '2000.00', '2026-02-11', $this->admin);

    assertMoneyEquals('7000.00', $account->fresh()->balance);
    assertMoneyEquals('7000.00', $second->balance_after);
});

test('a repayment is checked against the fresh outstanding, not a stale loan', function (): void {
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $this->member,
        $this->admin
    );
    // Total outstanding 11200.00; the stale $loan keeps saying so
    // even after repayments are recorded.
    $sheet = makeCollectionSheet($this->centre, '2026-02-01', 'Rahim Uddin');

    app(RepaymentService::class)->record(
        $sheet, $loan, '2000.00', '2026-02-01', 'Rahim Uddin', $this->admin
    );
    assertMoneyEquals('9200.00', totalOutstanding($loan->fresh()));

    // Asking for the original full 11200.00 on the stale loan: before
    // the fix the over-payment check passed on the stale total and
    // the allocation loop failed with a DomainException instead.
    expect(fn () => app(RepaymentService::class)->record(
        $sheet, $loan, '11200.00', '2026-02-02', 'Rahim Uddin', $this->admin
    ))->toThrow(ValidationException::class, 'exceeds the outstanding balance');

    assertMoneyEquals('9200.00', totalOutstanding($loan->fresh()), 'Outstanding must be unchanged after the rejected repayment.');
});

test('reversing the same repayment twice fails the second time', function (): void {
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $this->member,
        $this->admin
    );
    $sheet = makeCollectionSheet($this->centre, '2026-02-01', 'Rahim Uddin');

    $repayment = app(RepaymentService::class)->record(
        $sheet, $loan, '2000.00', '2026-02-01', 'Rahim Uddin', $this->admin
    );

    $service = app(RepaymentService::class);
    $service->reverse($repayment, $this->admin, 'Wrong amount collected.');
    assertMoneyEquals('11200.00', totalOutstanding($loan->fresh()));

    // $repayment is stale: reversed_at is still null in memory.
    // Before the fix the pre-transaction check passed on the stale
    // object and a second reversal was created.
    expect(fn () => $service->reverse($repayment, $this->admin, 'Duplicate reversal attempt.'))
        ->toThrow(DomainException::class, 'has already been reversed');

    assertMoneyEquals('11200.00', totalOutstanding($loan->fresh()), 'Outstanding must be restored exactly once.');
});
