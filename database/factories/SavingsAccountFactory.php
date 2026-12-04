<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SavingsAccount>
 */
class SavingsAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'account_no' => $this->faker->unique()->numerify('S-######'),
            'account_type' => $this->faker->randomElement(['general', 'dps']),
            'balance' => '0.00',
            'status' => 'active',
        ];
    }
}
