<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LoanProduct;
use App\Models\User;

class LoanProductPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LoanProduct $product): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function update(User $user, LoanProduct $product): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function delete(User $user, LoanProduct $product): bool
    {
        return $user->role === 'admin';
    }
}
