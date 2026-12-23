<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login is limited by Fortify. These account forms are limited here, per IP address,
 * so nobody can create hundreds of shops or flood mailboxes with reset links.
 */
class ThrottleAccountForms
{
    /** path => [attempts, per seconds] */
    private const LIMITS = [
        'register' => [5, 3600],
        'forgot-password' => [5, 900],
        'reset-password' => [10, 900],
        'two-factor-challenge' => [10, 300],
        'user/confirm-password' => [10, 300],
        'locale' => [30, 60],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && isset(self::LIMITS[$path = $request->path()])) {
            [$max, $seconds] = self::LIMITS[$path];
            $key = 'account-form:'.$path.':'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw new ThrottleRequestsException(headers: ['Retry-After' => RateLimiter::availableIn($key)]);
            }
            RateLimiter::hit($key, $seconds);
        }

        return $next($request);
    }
}
