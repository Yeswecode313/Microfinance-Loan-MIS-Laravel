<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Models\SavingsAccount;
use App\Models\SavingsTransaction;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Member savings and DPS accounts.
 *
 * Liability account: 2001 Member Savings Liability for general
 * accounts, 2002 DPS Liability for DPS accounts (both in the chart of
 * accounts). Interest on savings is an expense: 5002 Interest Expense
 * — WP1's chart-of-accounts seeder must include account 5002
 * (type `expense`, name "Interest Expense") alongside 5001.
 */
class SavingsService
{
    public function __construct(
        protected LedgerService $ledger,
        protected AuditService $audit,
    ) {
    }

    public function openAccount(Member $member, string $type, User $user): SavingsAccount
    {
        if (! in_array($type, ['general', 'dps'], true)) {
            throw ValidationException::withMessages([
                'account_type' => 'Savings account type must be general or dps.',
            ]);
        }

        if ($member->status !== 'active') {
            throw ValidationException::withMessages([
                'member_id' => 'A savings account can only be opened for an active member.',
            ]);
        }

        return DB::transaction(function () use ($member, $type, $user) {
            $account = SavingsAccount::create([
                'member_id' => $member->id,
                'account_no' => $this->nextAccountNo(),
                'account_type' => $type,
                'balance' => '0.00',
                'status' => 'active',
            ]);

            $this->audit->log($user, 'savings_account.opened', $account, null, $account->fresh()->toArray());

            return $account;
        });
    }

    /**
     * Deposit: ledger Dr 1001 Cash / Cr 2001 Member Savings Liability
     * (2002 DPS Liability for DPS accounts).
     */
    public function deposit(SavingsAccount $account, string $amount, string $txnDate, User $user): SavingsTransaction
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Deposit amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($account, $amount, $txnDate, $user) {
            // Lock the account row FIRST and re-read it: the new
            // balance must be computed from the freshly locked row,
            // never from a stale model passed in by the caller (or
            // read by a concurrent request before this transaction).
            $account = SavingsAccount::where('id', $account->id)->lockForUpdate()->firstOrFail();

            if ($account->status !== 'active') {
                throw new DomainException('Deposits can only be made to an active savings account.');
            }

            $newBalance = bcadd((string) $account->balance, $amount, 2);

            $transaction = SavingsTransaction::create([
                'savings_account_id' => $account->id,
                'txn_date' => $txnDate,
                'txn_type' => 'deposit',
                'amount' => $amount,
                'balance_after' => $newBalance,
            ]);

            $account->balance = $newBalance;
            $account->save();

            $this->ledger->post(
                'SAV-'.$account->account_no.'-'.$transaction->id,
                $txnDate,
                '1001',
                $this->liabilityCode($account),
                $amount,
                'Savings deposit '.$account->account_no,
                ['savings_transaction_id' => $transaction->id],
            );

            $this->audit->log($user, 'savings.deposit', $transaction, null, $transaction->toArray());

            return $transaction;
        });
    }

    /**
     * Withdrawal: REJECTED with an exception when the amount exceeds
     * the balance — a savings balance is never negative. Ledger
     * Dr 2001 Member Savings Liability (2002 for DPS) / Cr 1001 Cash.
     */
    public function withdraw(SavingsAccount $account, string $amount, string $txnDate, User $user): SavingsTransaction
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Withdrawal amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($account, $amount, $txnDate, $user) {
            // Lock the account row FIRST and re-read it: the
            // sufficient-funds check and the new balance must both
            // come from the freshly locked row. Checking the balance
            // before the transaction (on a possibly stale model)
            // lets two concurrent full-balance withdrawals both pass
            // and drive the balance negative.
            $account = SavingsAccount::where('id', $account->id)->lockForUpdate()->firstOrFail();

            if ($account->status !== 'active') {
                throw new DomainException('Withdrawals can only be made from an active savings account.');
            }

            if (bccomp($amount, (string) $account->balance, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Withdrawal amount exceeds the available balance of '.(string) $account->balance.'.',
                ]);
            }

            $newBalance = bcsub((string) $account->balance, $amount, 2);

            $transaction = SavingsTransaction::create([
                'savings_account_id' => $account->id,
                'txn_date' => $txnDate,
                'txn_type' => 'withdrawal',
                'amount' => $amount,
                'balance_after' => $newBalance,
            ]);

            $account->balance = $newBalance;
            $account->save();

            $this->ledger->post(
                'SAV-'.$account->account_no.'-'.$transaction->id,
                $txnDate,
                $this->liabilityCode($account),
                '1001',
                $amount,
                'Savings withdrawal '.$account->account_no,
                ['savings_transaction_id' => $transaction->id],
            );

            $this->audit->log($user, 'savings.withdrawal', $transaction, null, $transaction->toArray());

            return $transaction;
        });
    }

    /**
     * Post savings interest: ledger Dr 5002 Interest Expense /
     * Cr 2001 Member Savings Liability (2002 for DPS). The interest
     * is credited to the member's balance.
     *
     * NOTE for WP1: account 5002 "Interest Expense" (type `expense`)
     * must be added to the chart-of-accounts seed list; it is not in
     * the contract's original seed list, which ends at 5001.
     */
    public function postInterest(SavingsAccount $account, string $amount, string $txnDate, User $user): SavingsTransaction
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Interest amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($account, $amount, $txnDate, $user) {
            // Same lock + re-read as deposit/withdraw: the credited
            // balance must come from the freshly locked row, never
            // from a stale model passed in by the caller.
            $account = SavingsAccount::where('id', $account->id)->lockForUpdate()->firstOrFail();

            if ($account->status !== 'active') {
                throw new DomainException('Interest can only be posted to an active savings account.');
            }

            $newBalance = bcadd((string) $account->balance, $amount, 2);

            $transaction = SavingsTransaction::create([
                'savings_account_id' => $account->id,
                'txn_date' => $txnDate,
                'txn_type' => 'interest',
                'amount' => $amount,
                'balance_after' => $newBalance,
            ]);

            $account->balance = $newBalance;
            $account->save();

            $this->ledger->post(
                'SAV-'.$account->account_no.'-'.$transaction->id,
                $txnDate,
                '5002',
                $this->liabilityCode($account),
                $amount,
                'Savings interest '.$account->account_no,
                ['savings_transaction_id' => $transaction->id],
            );

            $this->audit->log($user, 'savings.interest', $transaction, null, $transaction->toArray());

            return $transaction;
        });
    }

    /**
     * Liability account for the savings type: 2001 for general
     * savings, 2002 DPS Liability for DPS accounts.
     */
    private function liabilityCode(SavingsAccount $account): string
    {
        return $account->account_type === 'dps' ? '2002' : '2001';
    }

    /**
     * Next savings account number, sequential within the transaction
     * (S-000001 …). The contract does not define an account-number
     * generator.
     */
    private function nextAccountNo(): string
    {
        $next = ((int) SavingsAccount::query()->max('id')) + 1;

        return 'S-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
