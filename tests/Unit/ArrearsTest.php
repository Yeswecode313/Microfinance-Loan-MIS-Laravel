<?php

declare(strict_types=1);

use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use App\Services\RepaymentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

test('an overdue instalment moves the loan to arrears', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    // Disbursed 2026-01-01, flat 2% over 6 months: first due 2026-02-01.
    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat']
    );

    expect($loan->status)->toBe('active');

    // Move past the first due date without any repayment.
    Carbon::setTestNow(Carbon::parse('2026-02-05'));
    app(LoanService::class)->refreshArrears();

    $loan->refresh();
    expect($loan->status)->toBe('arrears');

    $firstInstalment = $loan->schedules()->where('installment_no', 1)->firstOrFail();
    expect($firstInstalment->status)->toBe('overdue');
});

test('a fully repaid loan closes and never returns to arrears', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat']
    );
    $admin = User::factory()->create(['role' => 'admin']);

    Carbon::setTestNow(Carbon::parse('2026-02-05'));
    app(LoanService::class)->refreshArrears();
    expect($loan->fresh()->status)->toBe('arrears');

    // Repay the whole outstanding balance: principal 10000.00 + interest 1200.00.
    $sheet = makeCollectionSheet($loan->member->centre, '2026-02-05', 'Rahim Uddin');
    app(RepaymentService::class)->record(
        $sheet,
        $loan->fresh(),
        '11200.00',
        '2026-02-05',
        'Rahim Uddin',
        $admin
    );

    app(LoanService::class)->refreshArrears();

    $loan->refresh();
    expect($loan->status)->toBe('closed');
    expect($loan->closed_at)->not->toBeNull();
    assertMoneyEquals('0.00', $loan->outstanding_principal);
    assertMoneyEquals('0.00', $loan->outstanding_interest);
});

test('arrears cannot be set by hand through any route or service method', function (): void {
    // No service or model method may set arrears directly: the only path
    // is LoanService::refreshArrears(), driven by due dates and payments.
    expect(method_exists(LoanService::class, 'setArrears'))->toBeFalse();
    expect(method_exists(LoanService::class, 'markArrears'))->toBeFalse();
    expect(method_exists(LoanService::class, 'markAsArrears'))->toBeFalse();
    expect(method_exists(Loan::class, 'setArrears'))->toBeFalse();
    expect(method_exists(Loan::class, 'markArrears'))->toBeFalse();

    // No route may carry an arrears action either.
    $arrearsRoutes = collect(Route::getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn ($uri) => str_contains($uri, 'arrears'));

    expect($arrearsRoutes)->toBeEmpty();
});

test('refreshing arrears leaves a loan with no overdue instalment active', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-01-01'));

    $loan = disburseLoan(
        ['principal' => '10000.00', 'term_months' => 6],
        ['interest_rate' => '2.00', 'interest_method' => 'flat']
    );

    // Still before the first due date (2026-02-01): nothing is overdue.
    Carbon::setTestNow(Carbon::parse('2026-01-20'));
    app(LoanService::class)->refreshArrears();

    expect($loan->fresh()->status)->toBe('active');
});
