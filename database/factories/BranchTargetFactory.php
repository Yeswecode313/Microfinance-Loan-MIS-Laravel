<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Branch;
use App\Models\BranchTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BranchTarget>
 */
class BranchTargetFactory extends Factory
{
    protected $model = BranchTarget::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'period' => now()->format('Y-m'),
            'target_disbursement' => '500000.00',
            'target_collection' => '450000.00',
            'target_new_members' => 25,
            'target_savings' => '100000.00',
            'created_by' => null,
        ];
    }
}
