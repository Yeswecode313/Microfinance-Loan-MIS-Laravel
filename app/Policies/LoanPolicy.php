<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Loan $loan): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $loan->member->centre->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true);
    }

    public function update(User $user, Loan $loan): bool
    {
        if ($loan->status !== 'applied') {
            return false;
        }

        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $loan);
    }

    public function delete(User $user, Loan $loan): bool
    {
        return $user->role === 'admin' && $loan->status === 'applied';
    }

    public function approve(User $user, Loan $loan): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true)
            && $this->view($user, $loan);
    }

    public function disburse(User $user, Loan $loan): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true)
            && $this->view($user, $loan);
    }

    public function writeOff(User $user, Loan $loan): bool
    {
        return $user->role === 'admin';
    }
}
