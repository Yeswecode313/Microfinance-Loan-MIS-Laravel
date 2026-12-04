<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CollectionSheet;
use App\Models\User;

class CollectionSheetPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CollectionSheet $sheet): bool
    {
        if ($user->role === 'field_officer' && $user->branch_id !== null) {
            return $sheet->centre->branch_id === $user->branch_id;
        }

        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true);
    }

    public function update(User $user, CollectionSheet $sheet): bool
    {
        if ($sheet->status === 'posted') {
            return false;
        }

        return in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $sheet);
    }

    public function delete(User $user, CollectionSheet $sheet): bool
    {
        return $user->role === 'admin' && $sheet->status === 'draft';
    }

    public function finalize(User $user, CollectionSheet $sheet): bool
    {
        return $sheet->status === 'draft'
            && in_array($user->role, ['admin', 'branch_manager', 'field_officer'], true)
            && $this->view($user, $sheet);
    }

    public function post(User $user, CollectionSheet $sheet): bool
    {
        return $sheet->status === 'final'
            && in_array($user->role, ['admin', 'branch_manager'], true)
            && $this->view($user, $sheet);
    }
}
