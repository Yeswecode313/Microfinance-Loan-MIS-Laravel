<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Centre;
use App\Models\User;

class CentrePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Centre $centre): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $centre->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function update(User $user, Centre $centre): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true)
            && $this->view($user, $centre);
    }

    public function delete(User $user, Centre $centre): bool
    {
        return $user->role === 'admin';
    }
}
