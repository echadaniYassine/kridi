<?php

namespace App\Http\Middleware;

use App\Models\UserConnection;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers when each user last connected, from which IP address and browser (for the admin page).
 * Written at most every 5 minutes per device, and lines older than 90 days are deleted.
 */
class TrackConnection
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($user = $request->user()) {
            $ip = (string) $request->ip();
            $agent = mb_substr((string) $request->userAgent(), 0, 255);
            $fingerprint = sha1($ip.'|'.$agent);
            $seen = $request->session()->get('seen');

            if (! $seen || $seen['as'] !== $fingerprint || $seen['at'] < now()->subMinutes(5)->timestamp) {
                $connection = UserConnection::query()->firstOrNew(['user_id' => $user->id, 'fingerprint' => $fingerprint]);
                $connection->fill(['ip' => $ip, 'user_agent' => $agent, 'last_seen_at' => now()]);
                $connection->first_seen_at ??= now();
                $connection->save();

                UserConnection::query()->where('user_id', $user->id)->where('last_seen_at', '<', now()->subDays(90))->delete();
                $request->session()->put('seen', ['as' => $fingerprint, 'at' => now()->timestamp]);
            }
        }

        return $response;
    }
}
