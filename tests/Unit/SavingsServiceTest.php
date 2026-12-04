<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\LedgerService;
use App\Services\SavingsService;
use Illuminate\Validation\ValidationException;

test('opening an account starts with a zero balance', function (): void {
    $member = makeMember(makeCentre(makeBranch()));
    $admin = User::factory()->create(['role' => 'admin']);

    $account = app(SavingsService::class)->openAccount($member, 'general', $admin);

    expect($account->member_id)->toBe($member->id);
    expect($account->account_type)->toBe('general');
    expect($account->status)->toBe('active');
    expect($account->account_no)->toStartWith('S-');
    assertMoneyEquals('0.00', $account->balance);
});

test('deposit increases the balance and posts ledger entries', function (): void {
    $member = makeMember(makeCentre(makeBranch()));
    $admin = User::factory()->create(['role' => 'admin']);
    $service = app(SavingsService::class);

    $account = $service->openAccount($member, 'general', $admin);
    $txn = $service->deposit($account, '5000.00', '2026-02-10', $admin);

    expect($txn->txn_type)->toBe('deposit');
    assertMoneyEquals('5000.00', $txn->amount);
    assertMoneyEquals('5000.00', $txn->balance_after);

    $account->refresh();
    assertMoneyEquals('5000.00', $account->balance);

    // Ledger: Dr Cash / Cr Member Savings Liability.
    assertMoneyEquals('5000.00', app(LedgerService::class)->balance('2001'));
    assertMoneyEquals('5000.00', app(LedgerService::class)->balance('1001'));
});

test('withdrawal decreases the balance', function (): void {
    $member = makeMember(makeCentre(makeBranch()));
    $admin = User::factory()->create(['role' => 'admin']);
    $service = app(SavingsService::class);

    $account = $service->openAccount($member, 'general', $admin);
    $service->deposit($account, '5000.00', '2026-02-10', $admin);

    $txn = $service->withdraw($account, '2000.00', '2026-02-12', $admin);

    expect($txn->txn_type)->toBe('withdrawal');
    assertMoneyEquals('3000.00', $txn->balance_after);

    $account->refresh();
    assertMoneyEquals('3000.00', $account->balance);

    // Ledger: Dr Member Savings Liability / Cr Cash.
    assertMoneyEquals('3000.00', app(LedgerService::class)->balance('2001'));
});

test('withdrawal larger than the balance is rejected and the balance never goes negative', function (): void {
    $member = makeMember(makeCentre(makeBranch()));
    $admin = User::factory()->create(['role' => 'admin']);
    $service = app(SavingsService::class);

    $account = $service->openAccount($member, 'general', $admin);
    $service->deposit($account, '3000.00', '2026-02-10', $admin);

    try {
        $service->withdraw($account, '3000.01', '2026-02-12', $admin);
        $this->fail('Withdrawing more than the balance must be rejected.');
    } catch (ValidationException|DomainException $e) {
        expect($e->getMessage())->not->toBe('');
    }

    $account->refresh();
    assertMoneyEquals('3000.00', $account->balance, 'Balance must be unchanged after a rejected withdrawal.');
    expect($account->balance)->not->toStartWith('-');

    // Withdrawing the exact balance is allowed and leaves zero, never negative.
    $service->withdraw($account, '3000.00', '2026-02-12', $admin);
    assertMoneyEquals('0.00', $account->fresh()->balance);
});

test('interest posting increases the balance', function (): void {
    $member = makeMember(makeCentre(makeBranch()));
    $admin = User::factory()->create(['role' => 'admin']);
    $service = app(SavingsService::class);

    $account = $service->openAccount($member, 'general', $admin);
    $service->deposit($account, '10000.00', '2026-02-10', $admin);

    $txn = $service->postInterest($account, '250.00', '2026-02-28', $admin);

    expect($txn->txn_type)->toBe('interest');
    assertMoneyEquals('10250.00', $txn->balance_after);
    assertMoneyEquals('10250.00', $account->fresh()->balance);
});
