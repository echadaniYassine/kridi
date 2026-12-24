<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A shop that has not paid (or that the admin stopped) cannot use the app.
 * Nothing is deleted: everything comes back as soon as the admin records a payment.
 *
 * Still open: the "subscription ended" page, logout, language, the sync endpoints (so that work
 * done offline while the shop was paid is not lost; each item's date is checked there),
 * the customers' statement links, and the admin area for the platform admin.
 */
class EnsureSubscription
{
    private const OPEN = ['subscription.ended', 'logout', 'locale', 'offline', 'sync.*', 'statement.public*', 'admin.*'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isAdmin() || $user->shop->isActive() || $request->routeIs(...self::OPEN)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => __('Abonnement terminé : contactez le vendeur de Kridi pour le renouveler.')], 402)
            : redirect()->route('subscription.ended');
    }
}
