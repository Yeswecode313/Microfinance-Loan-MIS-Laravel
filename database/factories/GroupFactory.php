<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Centre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Group>
 */
class GroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'centre_id' => Centre::factory(),
            'name' => 'Samity '.$this->faker->numerify('##'),
            'code' => $this->faker->unique()->numerify('G-####'),
            'leader_member_id' => null,
            'meeting_day' => $this->faker->optional()->randomElement([
                'Saturday',
                'Sunday',
                'Monday',
            ]),
            'meeting_time' => $this->faker->optional()->randomElement([
                '09:00',
                '10:00',
                '11:00',
            ]),
            'status' => 'active',
        ];
    }
}
