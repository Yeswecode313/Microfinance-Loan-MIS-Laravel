<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Centre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * All values are synthetic sample data for demonstration.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $firstNames = [
            'Rahim',
            'Karim',
            'Fatema',
            'Ayesha',
            'Mohammad',
            'Nasrin',
            'Abdul',
            'Shirin',
            'Hasan',
            'Rina',
            'Jamal',
            'Salma',
            'Anwar',
            'Mina',
            'Faruk',
            'Rokeya',
        ];

        $lastNames = [
            'Uddin',
            'Begum',
            'Khatun',
            'Ahmed',
            'Hossain',
            'Rahman',
            'Ali',
            'Islam',
            'Chowdhury',
            'Akter',
            'Miah',
            'Sultana',
        ];

        return [
            'centre_id' => Centre::factory(),
            'group_id' => null,
            'member_no' => $this->faker->unique()->numerify('M-######'),
            'full_name' => $this->faker->randomElement($firstNames).' '.$this->faker->randomElement($lastNames),
            // Synthetic 10-digit national ID for the demonstration dataset.
            'nid_no' => $this->faker->regexify('[1-9][0-9]{9}'),
            'phone' => $this->faker->numerify('+8801#########'),
            'address' => $this->faker->address(),
            'date_of_birth' => $this->faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'guardian_name' => $this->faker->randomElement($firstNames).' '.$this->faker->randomElement($lastNames),
            'status' => 'active',
        ];
    }
}
