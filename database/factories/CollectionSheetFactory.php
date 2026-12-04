<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Centre;
use App\Models\CollectionSheet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CollectionSheet>
 */
class CollectionSheetFactory extends Factory
{
    protected $model = CollectionSheet::class;

    public function definition(): array
    {
        return [
            'centre_id' => Centre::factory(),
            'collection_date' => now()->toDateString(),
            'prepared_by' => $this->faker->name(),
            'status' => 'draft',
            'posted_at' => null,
            'posted_by' => null,
        ];
    }
}
