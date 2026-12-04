<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Branch;
use App\Models\ReceiptSequence;
use Illuminate\Support\Facades\DB;

/**
 * Per-branch sequential receipt numbers, e.g. DHA-000001.
 *
 * The sequence row is locked (lockForUpdate) inside a transaction so
 * two concurrent collections can never receive the same number.
 */
class ReceiptService
{
    public function next(Branch $branch): string
    {
        return DB::transaction(function () use ($branch) {
            $sequence = ReceiptSequence::query()
                ->where('branch_id', $branch->id)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = ReceiptSequence::create([
                    'branch_id' => $branch->id,
                    'next_no' => 1,
                ]);
            }

            $number = sprintf('%s-%06d', $branch->code, (int) $sequence->next_no);

            $sequence->next_no = (int) $sequence->next_no + 1;
            $sequence->save();

            return $number;
        });
    }
}
