<?php

declare(strict_types=1);

use App\Models\SavingsAccount;
use App\Services\LedgerService;

test('a member can open an account, deposit and withdraw', function (): void {
    actingAsRole('admin');
    $member = makeMember(makeCentre(makeBranch('DHA', 'Banani')));

    $this->post('/savings-accounts', [
        'member_id' => $member->id,
        'account_type' => 'general',
    ])->assertRedirect();

    $account = SavingsAccount::latest('id')->firstOrFail();
    expect($account->member_id)->toBe($member->id);
    expect($account->account_type)->toBe('general');
    expect($account->account_no)->toStartWith('S-');
    assertMoneyEquals('0.00', $account->balance);

    $this->post("/savings-accounts/{$account->id}/deposit", [
        'amount' => '5000.00',
        'txn_date' => '2026-02-10',
    ])->assertRedirect();
    assertMoneyEquals('5000.00', $account->fresh()->balance);

    $this->post("/savings-accounts/{$account->id}/withdraw", [
        'amount' => '2000.00',
        'txn_date' => '2026-02-12',
    ])->assertRedirect();
    assertMoneyEquals('3000.00', $account->fresh()->balance);

    // Two transactions recorded with running balances.
    $transactions = $account->fresh()->transactions()->orderBy('id')->get();
    expect($transactions)->toHaveCount(2);
    expect($transactions[0]->txn_type)->toBe('deposit');
    assertMoneyEquals('5000.00', $transactions[0]->balance_after);
    expect($transactions[1]->txn_type)->toBe('withdrawal');
    assertMoneyEquals('3000.00', $transactions[1]->balance_after);
});

test('over-withdrawal is rejected and the balance is unchanged', function (): void {
    actingAsRole('admin');
    $member = makeMember(makeCentre(makeBranch('DHA', 'Banani')));

    $this->post('/savings-accounts', [
        'member_id' => $member->id,
        'account_type' => 'general',
    ])->assertRedirect();

    $account = SavingsAccount::latest('id')->firstOrFail();

    $this->post("/savings-accounts/{$account->id}/deposit", [
        'amount' => '3000.00',
        'txn_date' => '2026-02-10',
    ])->assertRedirect();

    $response = $this->post("/savings-accounts/{$account->id}/withdraw", [
        'amount' => '9999.00',
        'txn_date' => '2026-02-12',
    ]);

    expect($response->status())->toBeIn([302, 422]);
    if ($response->status() === 302) {
        $response->assertSessionHasErrors();
    }

    assertMoneyEquals('3000.00', $account->fresh()->balance, 'Balance must be unchanged after a rejected withdrawal.');
});

test('savings transactions post ledger entries', function (): void {
    actingAsRole('admin');
    $member = makeMember(makeCentre(makeBranch('DHA', 'Banani')));

    $this->post('/savings-accounts', [
        'member_id' => $member->id,
        'account_type' => 'general',
    ])->assertRedirect();

    $account = SavingsAccount::latest('id')->firstOrFail();

    $this->post("/savings-accounts/{$account->id}/deposit", [
        'amount' => '5000.00',
        'txn_date' => '2026-02-10',
    ])->assertRedirect();

    $this->post("/savings-accounts/{$account->id}/withdraw", [
        'amount' => '2000.00',
        'txn_date' => '2026-02-12',
    ])->assertRedirect();

    // Ledger: deposit Dr Cash / Cr Savings Liability, withdrawal reverses it.
    $this->assertDatabaseCount('ledger_entries', 2);
    assertMoneyEquals('3000.00', app(LedgerService::class)->balance('2001'));
});
