<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Centre;
use App\Models\Group;
use App\Models\KycDocument;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Seeds 400 members across the centres and groups via the factory,
 * with one NID verification document per member. All values are
 * synthetic sample data for demonstration.
 *
 * Group leaders are assigned here, once members exist: the first
 * member of each group becomes its leader.
 */
class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $centres = Centre::with('groups')->get();

        for ($i = 0; $i < 400; $i++) {
            $centre = $centres->random();
            $group = $centre->groups->isNotEmpty() && random_int(1, 100) <= 90
                ? $centre->groups->random()
                : null;

            $member = Member::factory()->create([
                'centre_id' => $centre->id,
                'group_id' => $group?->id,
            ]);

            KycDocument::create([
                'member_id' => $member->id,
                'doc_type' => 'NID',
                'doc_ref' => $member->nid_no,
                'file_path' => null,
                'verified_at' => Carbon::now()->subDays(random_int(0, 180)),
            ]);
        }

        foreach (Group::all() as $group) {
            $leader = Member::where('group_id', $group->id)->orderBy('id')->first();

            if ($leader !== null) {
                $group->update(['leader_member_id' => $leader->id]);
            }
        }
    }
}
