<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\User;
use App\Policies\HeadOfficePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Head-office views have no model, so the HeadOfficePolicy is
        // wired to named gates here instead of model-policy discovery.
        // The routes also carry role:admin,branch_manager middleware;
        // the gates are the second layer, enforced by the controller.
        Gate::define('head-office.dashboard', fn (User $user): bool => app(HeadOfficePolicy::class)->viewDashboard($user));
        Gate::define('head-office.branch-report', fn (User $user, Branch $branch): bool => app(HeadOfficePolicy::class)->viewBranchReport($user, $branch));
        Gate::define('head-office.consolidated', fn (User $user): bool => app(HeadOfficePolicy::class)->viewConsolidated($user));
    }
}
