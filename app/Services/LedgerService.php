<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\LedgerEntry;
use Carbon\Carbon;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Double-entry ledger. Append-only: rows are never updated or deleted;
 * corrections are new reversing entries with debit/credit swapped.
 *
 * Sign rule for balances (see balance()):
 *  - asset and expense accounts normally carry a DEBIT balance,
 *    so balance = total debits - total credits;
 *  - liability, income and equity accounts normally carry a CREDIT
 *    balance, so balance = total credits - total debits.
 */
class LedgerService
{
    /**
     * Post one balanced ledger row.
     *
     * @param  array{loan_id?: int, repayment_id?: int, savings_transaction_id?: int}  $refs
     */
    public function post(
        string $txnRef,
        string $txnDate,
        string $debitCode,
        string $creditCode,
        string $amount,
        string $narration,
        array $refs = [],
    ): LedgerEntry {
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Ledger amount must be greater than zero.',
            ]);
        }

        if ($debitCode === $creditCode) {
            throw ValidationException::withMessages([
                'account' => 'Debit and credit accounts must be different.',
            ]);
        }

        $debitAccount = $this->accountOrFail($debitCode);
        $creditAccount = $this->accountOrFail($creditCode);

        return LedgerEntry::create([
            'txn_ref' => $txnRef,
            'txn_date' => $txnDate,
            'debit_account_id' => $debitAccount->id,
            'credit_account_id' => $creditAccount->id,
            'amount' => $amount,
            'narration' => $narration,
            'loan_id' => $refs['loan_id'] ?? null,
            'repayment_id' => $refs['repayment_id'] ?? null,
            'savings_transaction_id' => $refs['savings_transaction_id'] ?? null,
        ]);
    }

    /**
     * Post the reversing entry for an existing row: same amount, debit
     * and credit swapped, narration "Reversal of …". The reversal
     * inherits the original entry's references (loan / repayment /
     * savings transaction) unless $refs overrides them, so the
     * correction stays traceable.
     *
     * @param  array{loan_id?: int|null, repayment_id?: int|null, savings_transaction_id?: int|null}  $refs
     */
    public function reverse(LedgerEntry $entry, string $reason, array $refs = []): LedgerEntry
    {
        $narration = 'Reversal of '.$entry->narration;

        if (trim($reason) !== '') {
            $narration .= ': '.trim($reason);
        }

        return LedgerEntry::create([
            'txn_ref' => $entry->txn_ref.'-REV',
            'txn_date' => Carbon::today()->toDateString(),
            'debit_account_id' => $entry->credit_account_id,
            'credit_account_id' => $entry->debit_account_id,
            'amount' => (string) $entry->amount,
            'narration' => $narration,
            'loan_id' => $refs['loan_id'] ?? $entry->loan_id,
            'repayment_id' => $refs['repayment_id'] ?? $entry->repayment_id,
            'savings_transaction_id' => $refs['savings_transaction_id'] ?? $entry->savings_transaction_id,
        ]);
    }

    /**
     * Current balance of an account, as a decimal string.
     *
     * Sign rule: asset/expense = debits - credits; liability/income/
     * equity = credits - debits. A positive result means a balance in
     * the account's normal direction.
     */
    public function balance(string $accountCode): string
    {
        $account = $this->accountOrFail($accountCode);

        // Sum with bcmath over the stored decimal strings so the
        // balance stays exact (no float conversion of money).
        $debits = LedgerEntry::query()
            ->where('debit_account_id', $account->id)
            ->pluck('amount')
            ->reduce(fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2), '0.00');

        $credits = LedgerEntry::query()
            ->where('credit_account_id', $account->id)
            ->pluck('amount')
            ->reduce(fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2), '0.00');

        if (in_array($account->type, ['asset', 'expense'], true)) {
            return bcsub($debits, $credits, 2);
        }

        return bcsub($credits, $debits, 2);
    }

    private function accountOrFail(string $code): Account
    {
        $account = Account::query()->where('code', $code)->first();

        if ($account === null) {
            throw new DomainException("Account {$code} is not in the chart of accounts.");
        }

        return $account;
    }
}
