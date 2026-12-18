<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Http\ContentSecurityPolicy;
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
 * - a Content-Security-Policy (see ContentSecurityPolicy): lenient on inline
 *   scripts and styles, which the prototype and Cuba still use, but no plugins,
 *   no <base> hijack and no framing. See docs/07-operations/security-checklist.md.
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

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', ContentSecurityPolicy::header());
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
