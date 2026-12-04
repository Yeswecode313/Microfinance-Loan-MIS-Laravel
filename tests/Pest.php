<?php

declare(strict_types=1);

/*
 * Shared Pest bootstrap for the Microfinance Loan MIS suite.
 *
 * Every test runs on a fresh in-memory SQLite database (see phpunit.xml)
 * with the standard chart of accounts present, because every financial
 * service posts ledger entries against those account codes.
 *
 * RETURN-SHAPE NOTE FOR THE COORDINATOR (WP2)
 * The architecture contract pins service method signatures, but not every
 * return-array key. Tests below assert on the key names listed here; if
 * WP2 uses different keys, align the service (preferred) or the tests.
 *   ReportService::par30()      -> ['loans' => [...], 'atRiskOutstanding' => string,
 *                                    'totalOutstanding' => string, 'par30Ratio' => string 2dp]
 *   ReportService::otr()        -> ['due' => string, 'collectedOnTime' => string,
 *                                    'otrRatio' => string 2dp]
 *   ReportService::outstanding()-> ['rows' => [...], 'totals' => ['total_outstanding' => string, ...]]
 *   ReportService::dashboard()  -> ['totalOutstanding' => string, 'par30Amount' => string,
 *                                    'par30Ratio' => string, 'otr' => string,
 *                                    'todayCollections' => string, 'memberCount' => int,
 *                                    'activeLoanCount' => int, 'branchCount' => int]
 *   BranchReportService daily/monthly rows -> ['branch_id', 'branch_code', 'branch_name',
 *     'disbursed_count', 'disbursed_amount', 'collected_count', 'collected_amount',
 *     'savings_deposits', 'savings_withdrawals', 'new_members', 'active_loans', 'outstanding']
 *   BranchReportService::targetVsAchievement() -> ['branch_id', 'period',
 *     'targets' => ['disbursement', 'collection', 'new_members', 'savings'],
 *     'actuals' => [...same keys...],
 *     'achievement' => [...same keys, percentages as strings 2dp...]]
 *   BranchReportService::officerPerformance() rows -> ['collected_by', 'sheets_handled',
 *     'repayments_count', 'amount_collected', 'on_time_percent']
 *   MemberProfileService::profile() -> ['member', 'group', 'centre', 'branch',
 *     'kyc_documents', 'savings_accounts', 'loans',
 *     'total_borrowed', 'total_repaid', 'total_outstanding',
 *     'total_savings_balance', 'dps_balance']
 * Where a key is genuinely ambiguous, tests use pickValue() with a short
 * list of candidate names instead of one hard-coded key.
 */

use App\Models\Account;
use App\Models\Branch;
use App\Models\Centre;
use App\Models\CollectionSheet;
use App\Models\Loan;
use App\Models\LoanProduct;
use App\Models\Member;
use App\Models\User;
use App\Services\LoanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class)->in('Feature', 'Unit');
uses(RefreshDatabase::class)->in('Feature', 'Unit');

/*
 * NOTE: do NOT seed the chart of accounts with a `beforeEach` here.
 * A `beforeEach` registered in this file never fires for tests in the
 * Feature/Unit subdirectories under Pest 3.8 (verified 2026-12-04:
 * the hook was registered under this file's name and never looked up
 * for the test files). Seeding lives in Tests\TestCase::setUp() instead,
 * which runs after RefreshDatabase has rebuilt the database.
 */

/**
 * Create a user with the given role (and branch) and authenticate as them.
 */
function actingAsRole(string $role, ?Branch $branch = null): User
{
    $user = User::factory()->create([
        'role' => $role,
        'branch_id' => $branch?->id,
    ]);

    test()->actingAs($user);

    return $user;
}

/**
 * Seed the standard chart of accounts (ARCHITECTURE.md section 2.13).
 * Called before every test so ledger-posting services always resolve
 * their debit/credit account codes.
 */
function seedChartOfAccounts(): void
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
    ];

    foreach ($accounts as $account) {
        Account::factory()->create($account);
    }
}

/**
 * Compare two decimal-string money values at scale 2.
 */
function assertMoneyEquals(string $expected, mixed $actual, string $message = ''): void
{
    $actualString = is_string($actual) ? $actual : (string) $actual;

    PHPUnit\Framework\Assert::assertSame(
        0,
        bccomp($expected, $actualString, 2),
        $message !== '' ? $message : "Expected money value {$expected}, got {$actualString}."
    );
}

/**
 * Recursively collect every leaf value of a nested array as a string.
 */
function flattenValues(array $data): array
{
    $values = [];

    array_walk_recursive($data, function ($value) use (&$values): void {
        $values[] = (string) $value;
    });

    return $values;
}

/**
 * Recursively find the first value stored under any of the given keys.
 * Returns null when none of the keys exists anywhere in the array.
 */
function pickValue(array $data, array $keys): mixed
{
    foreach ($data as $key => $value) {
        if (in_array($key, $keys, true)) {
            return $value;
        }

        if (is_array($value)) {
            $found = pickValue($value, $keys);

            if ($found !== null) {
                return $found;
            }
        }
    }

    return null;
}

/**
 * Normalise a service result that may be a bare list of rows or an array
 * wrapping the rows under 'rows' / 'branches' / 'officers' / 'loans'.
 */
function asList(array $result): array
{
    if (array_is_list($result)) {
        return $result;
    }

    foreach (['rows', 'branches', 'officers', 'loans'] as $key) {
        if (isset($result[$key]) && is_array($result[$key])) {
            return $result[$key];
        }
    }

    return [$result];
}

/**
 * Normalise a service result that is either one row or a one-row list.
 */
function asRow(array $result): array
{
    if (array_is_list($result) && isset($result[0]) && is_array($result[0])) {
        return $result[0];
    }

    return $result;
}

/**
 * Find the consolidation row for one branch code inside a list of rows.
 */
function findBranchRow(array $rows, string $code): ?array
{
    foreach ($rows as $row) {
        if (! is_array($row)) {
            continue;
        }

        $rowCode = $row['branch_code'] ?? $row['code'] ?? $row['branch'] ?? null;

        if ($rowCode === $code) {
            return $row;
        }
    }

    return null;
}

/**
 * Find the officer-performance row for one collector name.
 */
function findOfficerRow(array $rows, string $name): ?array
{
    foreach ($rows as $row) {
        if (! is_array($row)) {
            continue;
        }

        $who = $row['collected_by'] ?? $row['officer'] ?? $row['name'] ?? null;

        if ($who === $name) {
            return $row;
        }
    }

    return null;
}

function makeBranch(string $code = 'DHA', string $name = 'Banani'): Branch
{
    return Branch::factory()->create(['code' => $code, 'name' => $name]);
}

function makeCentre(Branch $branch, array $attributes = []): Centre
{
    return Centre::factory()->create(array_merge(['branch_id' => $branch->id], $attributes));
}

function makeMember(Centre $centre, array $attributes = []): Member
{
    return Member::factory()->create(array_merge(['centre_id' => $centre->id], $attributes));
}

function makeLoanProduct(array $attributes = []): LoanProduct
{
    return LoanProduct::factory()->create(array_merge([
        'interest_rate' => '2.00',
        'interest_method' => 'flat',
        'min_term_months' => 1,
        'max_term_months' => 24,
        'min_amount' => '1000.00',
        'max_amount' => '500000.00',
    ], $attributes));
}

function makeCollectionSheet(Centre $centre, string $date, string $preparedBy = 'Rahim Uddin'): CollectionSheet
{
    return CollectionSheet::factory()->create([
        'centre_id' => $centre->id,
        'collection_date' => $date,
        'prepared_by' => $preparedBy,
        'status' => 'draft',
    ]);
}

/**
 * Drive a loan through the full service flow (apply -> approve -> disburse)
 * and return it in 'active' status with a generated schedule.
 * Pass a $member to reuse an existing member/branch; otherwise a fresh
 * branch, centre and member are created as sample records.
 */
function disburseLoan(
    array $loanAttributes = [],
    array $productAttributes = [],
    ?Member $member = null,
    ?User $user = null,
): Loan {
    $user ??= User::factory()->create(['role' => 'admin']);
    $member ??= makeMember(makeCentre(makeBranch()));
    $product = makeLoanProduct($productAttributes);

    $service = app(LoanService::class);

    $loan = $service->apply(array_merge([
        'member_id' => $member->id,
        'product_id' => $product->id,
        'principal' => '10000.00',
        'term_months' => 6,
        'application_date' => now()->toDateString(),
    ], $loanAttributes), $user);

    $service->approve($loan, $user);
    $service->disburse($loan->fresh(), $user);

    return $loan->fresh();
}

/**
 * Total outstanding of a loan (principal + interest) as a decimal string.
 */
function totalOutstanding(Loan $loan): string
{
    return bcadd((string) $loan->outstanding_principal, (string) $loan->outstanding_interest, 2);
}
