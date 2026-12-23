<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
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
        // Only the owner manages cashiers and reads the activity log
        Gate::define('manage-team', fn (User $user) => $user->isOwner() && ! $user->isDisabled());
        Gate::define('view-reports', fn (User $user) => $user->hasPermission(Permission::ViewReports));
    }
}
