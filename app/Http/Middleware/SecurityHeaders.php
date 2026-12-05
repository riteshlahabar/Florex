<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser protections on every response.
 *
 * - no framing by other sites (clickjacking on checkout and the admin panel)
 * - no MIME sniffing of uploads or JSON
 * - referrers trimmed to the origin when leaving the site
 * - camera, microphone and location never requested
 * - HSTS only over HTTPS, so local http://127.0.0.1 keeps working
 *
 * A Content-Security-Policy is not set yet: the storefront still has inline
 * prototype scripts. See docs/07-operations/security-checklist.md.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
