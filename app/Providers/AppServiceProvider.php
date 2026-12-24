<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // behind a host's proxy, the visitor's real IP is in X-Forwarded-For: trust only the proxies listed in .env
        if ($proxies = config('kridi.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // Production safety: never show stack traces (they leak paths, queries and secrets)
        if ($this->app->isProduction()) {
            if (config('app.debug')) {
                config(['app.debug' => false]);
                Log::warning('APP_DEBUG was true in production: forced off. Set APP_DEBUG=false in .env.');
            }
            URL::forceHttps(str_starts_with((string) config('app.url'), 'https://'));
        }

        // Passwords: at least 8 characters with letters and numbers
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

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
