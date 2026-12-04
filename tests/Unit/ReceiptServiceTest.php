<?php

declare(strict_types=1);

use App\Services\ReceiptService;
use Illuminate\Support\Facades\DB;

test('receipt sequences start at one and increment per branch', function (): void {
    $branch = makeBranch('DHA', 'Banani');
    $service = app(ReceiptService::class);

    expect($service->next($branch))->toBe('DHA-000001');
    expect($service->next($branch))->toBe('DHA-000002');
    expect($service->next($branch))->toBe('DHA-000003');
});

test('different branches have independent sequences', function (): void {
    $banani = makeBranch('DHA', 'Banani');
    $jashore = makeBranch('JAS', 'Jashore');
    $service = app(ReceiptService::class);

    expect($service->next($banani))->toBe('DHA-000001');
    expect($service->next($jashore))->toBe('JAS-000001');
    expect($service->next($banani))->toBe('DHA-000002');
    expect($service->next($jashore))->toBe('JAS-000002');
});

test('receipt numbers are unique per branch', function (): void {
    $branch = makeBranch('DHA', 'Banani');
    $service = app(ReceiptService::class);

    $numbers = [];
    for ($i = 0; $i < 5; $i++) {
        $numbers[] = $service->next($branch);
    }

    expect($numbers)->toHaveCount(5);
    expect(array_unique($numbers))->toHaveCount(5);
    expect($numbers)->toBe([
        'DHA-000001', 'DHA-000002', 'DHA-000003', 'DHA-000004', 'DHA-000005',
    ]);

    // The stored sequence has advanced past the last issued number.
    expect(DB::table('receipt_sequences')->where('branch_id', $branch->id)->value('next_no'))->toBe(6);
});
