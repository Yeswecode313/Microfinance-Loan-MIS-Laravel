<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BranchTarget;
use App\Models\User;

class BranchTargetPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function view(User $user, BranchTarget $target): bool
    {
        if (! in_array($user->role, ['admin', 'branch_manager'], true)) {
            return false;
        }

        if ($user->role === 'branch_manager' && $user->branch_id !== null) {
            return $target->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function update(User $user, BranchTarget $target): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true)
            && $this->view($user, $target);
    }

    public function delete(User $user, BranchTarget $target): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true)
            && $this->view($user, $target);
    }
}
