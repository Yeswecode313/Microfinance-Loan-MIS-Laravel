<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\LoanProduct>
 */
class LoanProductFactory extends Factory
{
    public function definition(): array
    {
        $products = [
            [
                'name' => 'General Loan',
                'code' => 'GL',
                'interest_rate' => '2.00',
                'interest_method' => 'flat',
                'min_term_months' => 6,
                'max_term_months' => 24,
                'min_amount' => '5000.00',
                'max_amount' => '100000.00',
            ],
            [
                'name' => 'Micro-Enterprise Loan',
                'code' => 'ME',
                'interest_rate' => '2.50',
                'interest_method' => 'declining',
                'min_term_months' => 6,
                'max_term_months' => 36,
                'min_amount' => '10000.00',
                'max_amount' => '500000.00',
            ],
            [
                'name' => 'Seasonal Loan',
                'code' => 'SL',
                'interest_rate' => '1.50',
                'interest_method' => 'flat',
                'min_term_months' => 3,
                'max_term_months' => 12,
                'min_amount' => '5000.00',
                'max_amount' => '50000.00',
            ],
            [
                'name' => 'DPS-Linked Loan',
                'code' => 'DL',
                'interest_rate' => '2.00',
                'interest_method' => 'declining',
                'min_term_months' => 12,
                'max_term_months' => 36,
                'min_amount' => '10000.00',
                'max_amount' => '200000.00',
            ],
        ];

        $product = $this->faker->randomElement($products);

        // The code is suffixed so repeated factory runs never collide on
        // the unique code column; the seeded catalogue keeps the plain codes.
        $product['code'] = $product['code'].'-'.$this->faker->unique()->numerify('###');
        $product['active'] = true;

        return $product;
    }
}
