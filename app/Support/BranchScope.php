<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BranchScope
{
    /**
     * Branches a user may see. A field officer sees only their own
     * branch; every other role sees all branches.
     *
     * @return Collection<int, Branch>
     */
    public static function visibleBranches(User $user): Collection
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return Branch::query()->where('id', $user->branch_id)->orderBy('name')->get();
        }

        return Branch::query()->orderBy('name')->get();
    }

    /**
     * Whether the given user is restricted to a single branch.
     */
    public static function isBranchRestricted(User $user): bool
    {
        return $user->role === 'field_officer' && $user->branch_id !== null;
    }

    /**
     * The single branch a branch-restricted user is confined to, or
     * null when the user may work across branches. This is the
     * "authorised branch" for write validation and report scoping:
     * a restricted user may only create records for, and only see
     * reports for, this branch.
     */
    public static function restrictedBranchId(User $user): ?int
    {
        return self::isBranchRestricted($user) ? (int) $user->branch_id : null;
    }

    /**
     * Restrict a members query to the field officer's own branch.
     * Members belong to a branch through their centre.
     */
    public static function scopeMembers(Builder $query, User $user): Builder
    {
        if (! self::isBranchRestricted($user)) {
            return $query;
        }

        return $query->whereHas('centre', function (Builder $centreQuery) use ($user): void {
            $centreQuery->where('branch_id', $user->branch_id);
        });
    }

    /**
     * Restrict a loans query to the field officer's own branch.
     * Loans belong to a branch through member -> centre.
     */
    public static function scopeLoans(Builder $query, User $user): Builder
    {
        if (! self::isBranchRestricted($user)) {
            return $query;
        }

        return $query->whereHas('member.centre', function (Builder $centreQuery) use ($user): void {
            $centreQuery->where('branch_id', $user->branch_id);
        });
    }

    /**
     * Restrict a collection sheets query to the field officer's own branch.
     * Sheets belong to a branch through their centre.
     */
    public static function scopeSheets(Builder $query, User $user): Builder
    {
        if (! self::isBranchRestricted($user)) {
            return $query;
        }

        return $query->whereHas('centre', function (Builder $centreQuery) use ($user): void {
            $centreQuery->where('branch_id', $user->branch_id);
        });
    }

    /**
     * Restrict a centres query to the field officer's own branch.
     */
    public static function scopeCentres(Builder $query, User $user): Builder
    {
        if (! self::isBranchRestricted($user)) {
            return $query;
        }

        return $query->where('branch_id', $user->branch_id);
    }

    /**
     * Restrict a groups query to the field officer's own branch.
     * Groups belong to a branch through their centre.
     */
    public static function scopeGroups(Builder $query, User $user): Builder
    {
        if (! self::isBranchRestricted($user)) {
            return $query;
        }

        return $query->whereHas('centre', function (Builder $centreQuery) use ($user): void {
            $centreQuery->where('branch_id', $user->branch_id);
        });
    }
}
