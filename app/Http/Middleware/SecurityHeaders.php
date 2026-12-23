<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser protections on every page:
 * - Content-Security-Policy: only our own scripts run (the one inline script carries a nonce),
 *   so injected <script> tags (XSS) are ignored by the browser
 * - no framing (clickjacking), no MIME sniffing, a strict referrer, no camera/mic/location
 * - HSTS: browsers only use HTTPS for this site (production only)
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        if (app()->isProduction() && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // the Vite dev server injects its own scripts: no CSP while developing with `npm run dev`
        if (! Vite::isRunningHot()) {
            $headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-".Vite::cspNonce()."'",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com", // style="width: 40%" on bars
                "font-src 'self' https://fonts.gstatic.com",
                "img-src 'self' data:",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "frame-ancestors 'none'",
                // reminders post here, then go on to WhatsApp
                "form-action 'self' https://wa.me https://api.whatsapp.com",
            ]));
        }

        return $response;
    }
}
