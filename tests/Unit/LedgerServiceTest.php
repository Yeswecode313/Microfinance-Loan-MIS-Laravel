<?php

declare(strict_types=1);

use App\Models\Account;
use App\Services\LedgerService;

test('posting creates a balanced entry', function (): void {
    $service = app(LedgerService::class);

    $entry = $service->post(
        'DISB-L-000001',
        '2026-02-10',
        '1101',
        '1001',
        '10000.00',
        'Loan disbursement for sample record L-000001'
    );

    $cash = Account::where('code', '1001')->firstOrFail();
    $loansReceivable = Account::where('code', '1101')->firstOrFail();

    expect($entry->debit_account_id)->toBe($loansReceivable->id);
    expect($entry->credit_account_id)->toBe($cash->id);
    assertMoneyEquals('10000.00', $entry->amount);
    expect($entry->txn_ref)->toBe('DISB-L-000001');

    $this->assertDatabaseHas('ledger_entries', [
        'txn_ref' => 'DISB-L-000001',
        'debit_account_id' => $loansReceivable->id,
        'credit_account_id' => $cash->id,
    ]);
});

test('balance follows the asset and liability sign rules', function (): void {
    $service = app(LedgerService::class);

    // Asset: balance = debits - credits.
    $service->post('REF-1', '2026-02-10', '1001', '1101', '5000.00', 'Sample receipt');
    assertMoneyEquals('5000.00', $service->balance('1001'), 'Cash (asset) balance must be debits minus credits.');
    assertMoneyEquals('-5000.00', $service->balance('1101'), 'Loans Receivable (asset) balance must be debits minus credits.');

    // Liability: balance = credits - debits.
    $service->post('REF-2', '2026-02-10', '1001', '2001', '3000.00', 'Sample savings deposit');
    assertMoneyEquals('3000.00', $service->balance('2001'), 'Member Savings Liability balance must be credits minus debits.');
    assertMoneyEquals('8000.00', $service->balance('1001'));

    // Income: balance = credits - debits.
    $service->post('REF-3', '2026-02-10', '1102', '4001', '200.00', 'Sample interest accrual');
    assertMoneyEquals('200.00', $service->balance('4001'), 'Interest Income balance must be credits minus debits.');

    // Expense: balance = debits - credits.
    $service->post('REF-4', '2026-02-10', '5001', '1101', '400.00', 'Sample write-off');
    assertMoneyEquals('400.00', $service->balance('5001'), 'Write-off Expense balance must be debits minus credits.');
});

test('reversal creates a swapped entry and restores balances', function (): void {
    $service = app(LedgerService::class);

    $entry = $service->post('REF-1', '2026-02-10', '1001', '2001', '3000.00', 'Sample savings deposit');

    assertMoneyEquals('3000.00', $service->balance('1001'));
    assertMoneyEquals('3000.00', $service->balance('2001'));

    $reversal = $service->reverse($entry, 'Sample correction of a misposted deposit');

    expect($reversal->debit_account_id)->toBe($entry->credit_account_id);
    expect($reversal->credit_account_id)->toBe($entry->debit_account_id);
    assertMoneyEquals('3000.00', $reversal->amount, 'Reversal must carry the same amount.');
    expect($reversal->narration)->toContain('Reversal of');

    // Both accounts are back to zero: the ledger is append-only, the
    // original row is untouched and the reversal nets it out.
    assertMoneyEquals('0.00', $service->balance('1001'));
    assertMoneyEquals('0.00', $service->balance('2001'));

    $this->assertDatabaseHas('ledger_entries', ['txn_ref' => 'REF-1']);
    expect($entry->fresh()->amount)->toBe('3000.00');
});
