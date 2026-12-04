<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LoanProduct;
use Illuminate\Database\Seeder;

/**
 * Seeds the four loan products from the contract (§9). Interest rates
 * are monthly percentages. A loan snapshots these terms at approval, so
 * later edits to a product never rewrite a disbursed loan's schedule.
 */
class LoanProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'General Loan',
                'code' => 'GL-001',
                'interest_rate' => '2.00',
                'interest_method' => 'flat',
                'min_term_months' => 6,
                'max_term_months' => 24,
                'min_amount' => '5000.00',
                'max_amount' => '100000.00',
                'active' => true,
            ],
            [
                'name' => 'Micro-Enterprise Loan',
                'code' => 'ME-001',
                'interest_rate' => '2.50',
                'interest_method' => 'declining',
                'min_term_months' => 6,
                'max_term_months' => 36,
                'min_amount' => '10000.00',
                'max_amount' => '500000.00',
                'active' => true,
            ],
            [
                'name' => 'Seasonal Loan',
                'code' => 'SL-001',
                'interest_rate' => '1.50',
                'interest_method' => 'flat',
                'min_term_months' => 3,
                'max_term_months' => 12,
                'min_amount' => '5000.00',
                'max_amount' => '50000.00',
                'active' => true,
            ],
            [
                'name' => 'DPS-Linked Loan',
                'code' => 'DL-001',
                'interest_rate' => '2.00',
                'interest_method' => 'declining',
                'min_term_months' => 12,
                'max_term_months' => 36,
                'min_amount' => '10000.00',
                'max_amount' => '200000.00',
                'active' => true,
            ],
        ];

        foreach ($products as $product) {
            LoanProduct::updateOrCreate(['code' => $product['code']], $product);
        }
    }
}
