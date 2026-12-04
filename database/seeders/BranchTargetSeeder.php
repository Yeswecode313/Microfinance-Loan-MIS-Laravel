<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds monthly branch targets for the current month and the past 11
 * months, one row per branch per month. All values are synthetic sample
 * data for demonstration.
 */
class BranchTargetSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@mis.demo')->firstOrFail();

        foreach (Branch::all() as $branch) {
            for ($monthsAgo = 11; $monthsAgo >= 0; $monthsAgo--) {
                $period = Carbon::now()->subMonths($monthsAgo)->format('Y-m');

                BranchTarget::updateOrCreate(
                    ['branch_id' => $branch->id, 'period' => $period],
                    [
                        'target_disbursement' => $this->money(random_int(800000, 1500000)),
                        'target_collection' => $this->money(random_int(700000, 1400000)),
                        'target_new_members' => random_int(25, 60),
                        'target_savings' => $this->money(random_int(150000, 400000)),
                        'created_by' => $admin->id,
                    ]
                );
            }
        }
    }

    private function money(int $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
