<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Member $member): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $member->centre->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true);
    }

    public function update(User $user, Member $member): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $member);
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->role === 'admin';
    }
}
