<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->randomElement([
                'Banani',
                'Jashore',
                'Chattogram',
                'Khulna',
                'Rajshahi',
                'Sylhet',
                'Barishal',
                'Rangpur',
            ]).' Branch',
            'code' => $this->faker->unique()->regexify('[A-Z]{3}'),
            'address' => $this->faker->address(),
            'phone' => $this->faker->numerify('+8801#########'),
        ];
    }
}
