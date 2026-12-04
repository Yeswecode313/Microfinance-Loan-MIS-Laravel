<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Group $group): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $group->centre->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true);
    }

    public function update(User $user, Group $group): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $group);
    }

    public function delete(User $user, Group $group): bool
    {
        return $user->role === 'admin';
    }
}
