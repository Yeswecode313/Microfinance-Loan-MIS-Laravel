<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Centre>
 */
class CentreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'name' => $this->faker->randomElement([
                'Banani',
                'Mohakhali',
                'Mirpur',
                'Jashore Sadar',
                'Jhikargachha',
                'Agrabad',
                'Halishahar',
                'Patiya',
            ]).' Centre '.$this->faker->numerify('##'),
            'code' => $this->faker->unique()->numerify('C-####'),
            'meeting_day' => $this->faker->randomElement([
                'Saturday',
                'Sunday',
                'Monday',
                'Tuesday',
            ]),
            'meeting_time' => $this->faker->randomElement([
                '09:00',
                '10:00',
                '11:00',
            ]),
        ];
    }
}
