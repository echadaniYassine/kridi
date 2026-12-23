<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The platform admin area: only users marked is_admin, and only with two-step login turned on. */
class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_admin && ! $user->isDisabled(), 404); // hide that the page exists

        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('settings.edit')
                ->with('status', __('Activez la vérification en deux étapes pour ouvrir l’administration.'));
        }

        return $next($request);
    }
}
