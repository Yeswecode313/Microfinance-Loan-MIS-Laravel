<?php

declare(strict_types=1);

use App\Models\Loan;
use App\Services\ScheduleService;
use Carbon\Carbon;

test('flat schedule totals match principal plus interest exactly', function (): void {
    $service = app(ScheduleService::class);

    $rows = $service->flatSchedule('10000.00', '2.00', 6, Carbon::parse('2026-01-15'));

    expect($rows)->toHaveCount(6);
    expect(array_column($rows, 'installment_no'))->toBe([1, 2, 3, 4, 5, 6]);

    $principalSum = '0.00';
    $interestSum = '0.00';
    $totalSum = '0.00';

    foreach ($rows as $row) {
        $principalSum = bcadd($principalSum, (string) $row['principal_due'], 2);
        $interestSum = bcadd($interestSum, (string) $row['interest_due'], 2);
        $totalSum = bcadd($totalSum, (string) $row['total_due'], 2);

        // Every row must balance: principal + interest = total.
        assertMoneyEquals(
            bcadd((string) $row['principal_due'], (string) $row['interest_due'], 2),
            $row['total_due'],
            'Instalment row does not balance.'
        );
    }

    // Flat: total interest = 10000 x 2% x 6 = 1200.00.
    assertMoneyEquals('10000.00', $principalSum, 'Principal parts must sum to the principal.');
    assertMoneyEquals('1200.00', $interestSum, 'Interest parts must sum to the flat total interest.');
    assertMoneyEquals('11200.00', $totalSum, 'Instalments must sum to principal plus interest.');

    // Five instalments of 1866.67 leave 1866.65 for the last one.
    assertMoneyEquals('1866.65', $rows[5]['total_due'], 'Last instalment must absorb the rounding difference.');

    // First due date is one month after the start date.
    expect(Carbon::parse($rows[0]['due_date'])->toDateString())->toBe('2026-02-15');
    expect(Carbon::parse($rows[5]['due_date'])->toDateString())->toBe('2026-07-15');
});

test('declining schedule amortises to zero', function (): void {
    $service = app(ScheduleService::class);

    $rows = $service->decliningSchedule('12000.00', '2.00', 12, Carbon::parse('2026-01-15'));

    expect($rows)->toHaveCount(12);

    $principalSum = '0.00';
    $interestSum = '0.00';

    foreach ($rows as $row) {
        $principalSum = bcadd($principalSum, (string) $row['principal_due'], 2);
        $interestSum = bcadd($interestSum, (string) $row['interest_due'], 2);

        assertMoneyEquals(
            bcadd((string) $row['principal_due'], (string) $row['interest_due'], 2),
            $row['total_due'],
            'Instalment row does not balance.'
        );
    }

    // Principal parts must repay the whole principal: final outstanding 0.00.
    assertMoneyEquals('12000.00', $principalSum, 'Declining schedule must amortise the full principal.');

    // First month interest is charged on the full outstanding principal.
    assertMoneyEquals('240.00', $rows[0]['interest_due'], 'First declining interest is 2% of 12000.00.');

    // Interest falls as the outstanding principal falls.
    expect((float) $rows[0]['interest_due'])->toBeGreaterThan((float) $rows[11]['interest_due']);
    expect((float) $interestSum)->toBeGreaterThan(0);

    expect(Carbon::parse($rows[0]['due_date'])->toDateString())->toBe('2026-02-15');
    expect(Carbon::parse($rows[11]['due_date'])->toDateString())->toBe('2027-01-15');
});

test('schedule generation uses the loan frozen rate and method', function (): void {
    $product = makeLoanProduct(['interest_rate' => '2.00', 'interest_method' => 'flat']);

    $loan = Loan::factory()->create([
        'product_id' => $product->id,
        'member_id' => makeMember(makeCentre(makeBranch()))->id,
        'principal' => '10000.00',
        'interest_rate' => '2.00',
        'interest_method' => 'flat',
        'term_months' => 6,
        'disbursement_date' => '2026-01-15',
        'status' => 'approved',
    ]);

    $before = app(ScheduleService::class)->generate($loan);

    // The product changes after approval: rate up, method switched.
    $product->update(['interest_rate' => '5.00', 'interest_method' => 'declining']);

    $after = app(ScheduleService::class)->generate($loan->fresh());

    expect($after)->toEqual($before);

    $interestSum = '0.00';
    foreach ($after as $row) {
        $interestSum = bcadd($interestSum, (string) $row['interest_due'], 2);
    }
    assertMoneyEquals('1200.00', $interestSum, 'Regenerated schedule must keep the frozen flat interest total.');
});

test('first due date is one month after disbursement', function (): void {
    $loan = Loan::factory()->create([
        'product_id' => makeLoanProduct()->id,
        'member_id' => makeMember(makeCentre(makeBranch()))->id,
        'principal' => '10000.00',
        'interest_rate' => '2.00',
        'interest_method' => 'flat',
        'term_months' => 6,
        'disbursement_date' => '2026-01-15',
        'status' => 'approved',
    ]);

    $rows = app(ScheduleService::class)->generate($loan);

    expect($rows)->toHaveCount(6);
    expect(Carbon::parse($rows[0]['due_date'])->toDateString())->toBe('2026-02-15');
    expect(Carbon::parse($rows[1]['due_date'])->toDateString())->toBe('2026-03-15');
});
