<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\MemberProfileService;
use App\Services\RepaymentService;
use App\Services\SavingsService;
use Carbon\Carbon;

test('profile totals aggregate across loans and savings accounts', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $branch = makeBranch('DHA', 'Banani');
    $centre = makeCentre($branch);
    $member = makeMember($centre, ['full_name' => 'Rahim Uddin']);
    $admin = User::factory()->create(['role' => 'admin']);
    $service = app(MemberProfileService::class);

    // Loan 1: 10000.00 flat 2% over 6 months (total 11200.00), repay 2000.00.
    $loanOne = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );
    $sheet = makeCollectionSheet($centre, '2026-01-15', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheet, $loanOne->fresh(), '2000.00', '2026-01-15', 'Rahim Uddin', $admin
    );

    // Loan 2: 5000.00 flat 2% over 6 months (total 5600.00), no repayments.
    disburseLoan(
        ['principal' => '5000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    // General savings: deposit 5000.00, withdraw 1000.00 -> 4000.00.
    $general = app(SavingsService::class)->openAccount($member, 'general', $admin);
    app(SavingsService::class)->deposit($general, '5000.00', '2026-01-15', $admin);
    app(SavingsService::class)->withdraw($general, '1000.00', '2026-01-20', $admin);

    // DPS: deposit 2000.00.
    $dps = app(SavingsService::class)->openAccount($member, 'dps', $admin);
    app(SavingsService::class)->deposit($dps, '2000.00', '2026-01-15', $admin);

    $profile = $service->profile($member->fresh());

    // Borrowed 15000.00, repaid 2000.00, outstanding 14800.00.
    assertMoneyEquals('15000.00', (string) pickValue($profile, ['total_borrowed', 'borrowed', 'totalBorrowed']));
    assertMoneyEquals('2000.00', (string) pickValue($profile, ['total_repaid', 'repaid', 'totalRepaid']));
    assertMoneyEquals('14800.00', (string) pickValue($profile, ['total_outstanding', 'outstanding', 'totalOutstanding']));

    // Savings 6000.00 in total, of which 2000.00 is DPS.
    assertMoneyEquals('6000.00', (string) pickValue($profile, ['total_savings_balance', 'savings_balance', 'totalSavingsBalance']));
    assertMoneyEquals('2000.00', (string) pickValue($profile, ['dps_balance', 'dpsBalance']));

    // Both loans and both savings accounts appear in the record.
    $loans = pickValue($profile, ['loans']);
    expect($loans)->not->toBeNull();
    expect(count($loans))->toBe(2);

    $accounts = pickValue($profile, ['savings_accounts', 'savingsAccounts']);
    expect($accounts)->not->toBeNull();
    expect(count($accounts))->toBe(2);

    $profileMember = pickValue($profile, ['member']);
    expect($profileMember->id)->toBe($member->id);
});

test('search matches member number, name, phone and national id', function (): void {
    $member = makeMember(makeCentre(makeBranch()), [
        'member_no' => 'M-000001',
        'full_name' => 'Rahim Uddin',
        'phone' => '+8801712345678',
        'nid_no' => '1234567890',
    ]);
    $admin = User::factory()->create(['role' => 'admin']);
    $service = app(MemberProfileService::class);

    expect($service->search('M-000001', $admin)->pluck('id'))->toContain($member->id);
    expect($service->search('Rahim', $admin)->pluck('id'))->toContain($member->id);
    expect($service->search('1712345678', $admin)->pluck('id'))->toContain($member->id);
    expect($service->search('1234567890', $admin)->pluck('id'))->toContain($member->id);

    // A query matching nothing returns an empty collection.
    expect($service->search('No Such Member', $admin))->toHaveCount(0);
});

test('search respects field officer branch scoping', function (): void {
    $branchA = makeBranch('DHA', 'Banani');
    $branchB = makeBranch('JAS', 'Jashore');

    $memberA = makeMember(makeCentre($branchA), ['full_name' => 'Rahim Uddin']);
    $memberB = makeMember(makeCentre($branchB), ['full_name' => 'Rahim Hossain']);

    $officer = actingAsRole('field_officer', $branchA);
    $service = app(MemberProfileService::class);

    $results = $service->search('Rahim', $officer);

    expect($results->pluck('id'))->toContain($memberA->id);
    expect($results->pluck('id'))->not->toContain($memberB->id);

    // An admin sees members from every branch.
    $admin = User::factory()->create(['role' => 'admin']);
    $adminResults = $service->search('Rahim', $admin);
    expect($adminResults->pluck('id'))->toContain($memberA->id);
    expect($adminResults->pluck('id'))->toContain($memberB->id);
});
