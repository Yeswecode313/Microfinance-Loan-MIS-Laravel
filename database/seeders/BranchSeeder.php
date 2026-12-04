<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

/**
 * Seeds the three demonstration branches. Addresses and phone numbers
 * are synthetic sample data for demonstration.
 */
class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'name' => 'Banani',
                'code' => 'DHA',
                'address' => 'Road 7, Banani, Dhaka',
                'phone' => '+8801712000001',
            ],
            [
                'name' => 'Jashore',
                'code' => 'JAS',
                'address' => 'Mujib Road, Jashore',
                'phone' => '+8801712000002',
            ],
            [
                'name' => 'Chattogram',
                'code' => 'CTG',
                'address' => 'Agrabad, Chattogram',
                'phone' => '+8801712000003',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['code' => $branch['code']], $branch);
        }
    }
}
