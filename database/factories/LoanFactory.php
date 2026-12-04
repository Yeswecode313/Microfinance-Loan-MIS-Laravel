<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LoanProduct;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'product_id' => LoanProduct::factory(),
            'loan_no' => $this->faker->unique()->numerify('L-######'),
            'principal' => number_format($this->faker->numberBetween(5000, 100000), 2, '.', ''),
            'interest_rate' => '2.00',
            'interest_method' => 'flat',
            'term_months' => $this->faker->numberBetween(6, 24),
            'application_date' => $this->faker->dateTimeBetween('-12 months', 'now')->format('Y-m-d'),
            'disbursement_date' => null,
            'status' => 'applied',
            'outstanding_principal' => '0.00',
            'outstanding_interest' => '0.00',
            'approved_by' => null,
            'approved_at' => null,
            'disbursed_by' => null,
            'write_off_reason' => null,
            'write_off_by' => null,
            'closed_at' => null,
        ];
    }
}
