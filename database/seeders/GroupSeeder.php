<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Centre;
use App\Models\Group;
use Illuminate\Database\Seeder;

/**
 * Seeds 2-3 samity groups per centre (27 groups across 11 centres).
 * Group leaders are assigned by MemberSeeder once members exist.
 */
class GroupSeeder extends Seeder
{
    public function run(): void
    {
        $sequence = 1;

        foreach (Centre::orderBy('id')->get() as $centre) {
            $count = 2 + ($centre->id % 2);

            for ($g = 1; $g <= $count; $g++) {
                $code = 'G-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

                Group::updateOrCreate(
                    ['code' => $code],
                    [
                        'centre_id' => $centre->id,
                        'name' => $centre->name.' Samity '.$g,
                        'leader_member_id' => null,
                        'meeting_day' => $centre->meeting_day,
                        'meeting_time' => $centre->meeting_time,
                        'status' => 'active',
                    ]
                );

                $sequence++;
            }
        }
    }
}
