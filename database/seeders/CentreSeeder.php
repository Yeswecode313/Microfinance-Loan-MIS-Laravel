<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Centre;
use Illuminate\Database\Seeder;

/**
 * Seeds 11 centres across the three branches (4 Banani, 4 Jashore,
 * 3 Chattogram).
 */
class CentreSeeder extends Seeder
{
    public function run(): void
    {
        $centres = [
            ['branch' => 'DHA', 'name' => 'Banani Centre 01', 'code' => 'C-0001', 'meeting_day' => 'Saturday', 'meeting_time' => '10:00'],
            ['branch' => 'DHA', 'name' => 'Banani Centre 02', 'code' => 'C-0002', 'meeting_day' => 'Sunday', 'meeting_time' => '10:00'],
            ['branch' => 'DHA', 'name' => 'Mohakhali Centre 01', 'code' => 'C-0003', 'meeting_day' => 'Saturday', 'meeting_time' => '09:00'],
            ['branch' => 'DHA', 'name' => 'Mirpur Centre 01', 'code' => 'C-0004', 'meeting_day' => 'Monday', 'meeting_time' => '11:00'],
            ['branch' => 'JAS', 'name' => 'Jashore Sadar Centre 01', 'code' => 'C-0005', 'meeting_day' => 'Saturday', 'meeting_time' => '10:00'],
            ['branch' => 'JAS', 'name' => 'Jashore Sadar Centre 02', 'code' => 'C-0006', 'meeting_day' => 'Sunday', 'meeting_time' => '09:00'],
            ['branch' => 'JAS', 'name' => 'Jhikargachha Centre 01', 'code' => 'C-0007', 'meeting_day' => 'Saturday', 'meeting_time' => '11:00'],
            ['branch' => 'JAS', 'name' => 'Benapole Centre 01', 'code' => 'C-0008', 'meeting_day' => 'Tuesday', 'meeting_time' => '10:00'],
            ['branch' => 'CTG', 'name' => 'Agrabad Centre 01', 'code' => 'C-0009', 'meeting_day' => 'Saturday', 'meeting_time' => '10:00'],
            ['branch' => 'CTG', 'name' => 'Halishahar Centre 01', 'code' => 'C-0010', 'meeting_day' => 'Sunday', 'meeting_time' => '10:00'],
            ['branch' => 'CTG', 'name' => 'Patiya Centre 01', 'code' => 'C-0011', 'meeting_day' => 'Monday', 'meeting_time' => '09:00'],
        ];

        foreach ($centres as $centre) {
            $branch = Branch::where('code', $centre['branch'])->firstOrFail();

            Centre::updateOrCreate(
                ['code' => $centre['code']],
                [
                    'branch_id' => $branch->id,
                    'name' => $centre['name'],
                    'meeting_day' => $centre['meeting_day'],
                    'meeting_time' => $centre['meeting_time'],
                ]
            );
        }
    }
}
