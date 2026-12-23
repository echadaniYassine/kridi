<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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
        // Remember when each person last logged in (shown to the owner on the Team page)
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        // Only the owner manages cashiers and reads the activity log
        Gate::define('manage-team', fn (User $user) => $user->isOwner() && ! $user->isDisabled());
        Gate::define('view-reports', fn (User $user) => $user->hasPermission(Permission::ViewReports));
    }
}
