<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Branch $branch): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $branch->id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->role === 'admin';
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $user->role === 'admin';
    }
}
