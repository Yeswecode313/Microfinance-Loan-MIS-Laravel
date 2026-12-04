<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\SavingsService;
use Carbon\Carbon;

test('member search page finds by name and member number', function (): void {
    actingAsRole('admin');
    $centre = makeCentre(makeBranch('DHA', 'Banani'));

    $member = makeMember($centre, [
        'member_no' => 'M-000001',
        'full_name' => 'Rahim Uddin',
    ]);
    makeMember($centre, [
        'member_no' => 'M-000002',
        'full_name' => 'Karim Hossain',
    ]);

    $this->get('/members/search?q=Rahim')->assertOk()
        ->assertSee('Rahim Uddin')
        ->assertDontSee('Karim Hossain');

    $this->get('/members/search?q=M-000001')->assertOk()
        ->assertSee('Rahim Uddin')
        ->assertDontSee('Karim Hossain');
});

test('profile page shows savings, loans and repayments in one record', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $admin = User::factory()->create(['role' => 'admin']);
    $centre = makeCentre(makeBranch('DHA', 'Banani'));
    $member = makeMember($centre, ['full_name' => 'Rahim Uddin']);

    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat'],
        $member,
        $admin
    );

    $account = app(SavingsService::class)->openAccount($member, 'general', $admin);
    app(SavingsService::class)->deposit($account, '5000.00', '2026-01-15', $admin);

    actingAsRole('admin');

    $this->get("/members/{$member->id}/profile")
        ->assertOk()
        ->assertSee('Rahim Uddin')
        ->assertSee($loan->loan_no)
        ->assertSee($account->account_no)
        ->assertSee('5,000.00');
});
