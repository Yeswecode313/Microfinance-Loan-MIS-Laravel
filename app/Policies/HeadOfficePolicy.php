<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

/**
 * Head-office views consolidate every branch, so they are reserved
 * for head-office roles (admin and branch manager). There is no
 * HeadOffice model, so this policy is wired to named gates in
 * AppServiceProvider instead of Laravel's model-policy discovery.
 *
 * A branch manager's remit is head-office level (see the route
 * comment in routes/web.php and BranchPolicy, which likewise treats
 * branch managers as cross-branch); only field officers are
 * branch-confined, and they are denied here outright.
 */
class HeadOfficePolicy
{
    public function viewDashboard(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function viewBranchReport(User $user, Branch $branch): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }

    public function viewConsolidated(User $user): bool
    {
        return in_array($user->role, ['admin', 'branch_manager'], true);
    }
}
