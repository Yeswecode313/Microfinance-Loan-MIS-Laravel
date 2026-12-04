<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\LedgerEntry;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds the standard chart of accounts (contract §2.13), plus
 * 5002 Interest Expense, used by SavingsService::postInterest (§3),
 * and 3001 Capital Fund, used for the opening balance below.
 * Idempotent: records are matched by their unique code.
 *
 * Opening balance: the sample dataset starts with a capital fund
 * injection (Dr Cash / Cr Capital Fund, BDT 150,000,000) so the
 * seeded cash position stays positive after the sample loans are
 * disbursed. The entry is a plain ledger row, created once
 * (matched by its reference), because no loan or member exists yet
 * for a service call.
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['code' => '1001', 'name' => 'Cash', 'type' => 'asset', 'is_system' => true],
            ['code' => '1101', 'name' => 'Loans Receivable', 'type' => 'asset', 'is_system' => true],
            ['code' => '1102', 'name' => 'Interest Receivable', 'type' => 'asset', 'is_system' => true],
            ['code' => '2001', 'name' => 'Member Savings Liability', 'type' => 'liability', 'is_system' => true],
            ['code' => '2002', 'name' => 'DPS Liability', 'type' => 'liability', 'is_system' => true],
            ['code' => '4001', 'name' => 'Interest Income', 'type' => 'income', 'is_system' => true],
            ['code' => '4002', 'name' => 'Fee Income', 'type' => 'income', 'is_system' => true],
            ['code' => '5001', 'name' => 'Write-off Expense', 'type' => 'expense', 'is_system' => true],
            ['code' => '5002', 'name' => 'Interest Expense', 'type' => 'expense', 'is_system' => true],
            ['code' => '3001', 'name' => 'Capital Fund', 'type' => 'equity', 'is_system' => true],
        ];

        foreach ($accounts as $account) {
            Account::updateOrCreate(['code' => $account['code']], $account);
        }

        $cash = Account::where('code', '1001')->firstOrFail();
        $capital = Account::where('code', '3001')->firstOrFail();

        LedgerEntry::firstOrCreate(
            ['txn_ref' => 'OPENING-000001'],
            [
                'txn_date' => Carbon::today()->toDateString(),
                'debit_account_id' => $cash->id,
                'credit_account_id' => $capital->id,
                'amount' => '150000000.00',
                'narration' => 'Opening cash balance — capital fund injection (sample data)',
            ],
        );
    }
}
