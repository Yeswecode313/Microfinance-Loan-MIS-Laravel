<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SavingsAccount;
use App\Models\User;

class SavingsAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SavingsAccount $account): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $account->member->centre->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true);
    }

    public function update(User $user, SavingsAccount $account): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $account);
    }

    public function delete(User $user, SavingsAccount $account): bool
    {
        return $user->role === 'admin';
    }

    public function deposit(User $user, SavingsAccount $account): bool
    {
        return $account->status === 'active'
            && in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $account);
    }

    public function withdraw(User $user, SavingsAccount $account): bool
    {
        return $account->status === 'active'
            && in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $account);
    }
}
