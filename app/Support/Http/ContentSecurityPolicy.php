<?php

declare(strict_types=1);

namespace App\Support\Http;

use Illuminate\Support\Facades\Vite;

/**
 * The Content-Security-Policy every response carries.
 *
 * Deliberately lenient where today's pages need it, strict where it costs
 * nothing:
 * - scripts: 'self' plus 'unsafe-inline' (prototype and admin inline scripts,
 *   on* handlers in Cuba markup) and 'unsafe-eval' (Alpine, bundled with
 *   Livewire, compiles its expressions with `new Function`);
 * - styles: 'self', 'unsafe-inline' (style="" attributes and Livewire) and
 *   Google Fonts' stylesheet host; fonts from 'self', data: and its font host;
 * - images: 'self', data:, blob: (upload previews) and any https: source;
 * - connect / form-action: 'self', and Razorpay as below;
 * - Razorpay Checkout: its script host; its API host for the payment frame,
 *   the preferences script and the form its script posts for a bank page; and
 *   the host its script reports to. Taken from checkout.js itself on
 *   24-12-2026 - Razorpay publishes no list for a CSP;
 * - Google Analytics 4: its script host and the hosts it reports to, as Google
 *   lists them for a CSP. Nothing is loaded from them until an admin has entered
 *   a measurement ID and the visitor accepts;
 * - object-src 'none', base-uri 'self', frame-ancestors 'self' - no plugins,
 *   no <base> hijack, no framing by other sites.
 *
 * While `npm run dev` runs, the Vite dev server's origin (and its websocket)
 * is allowed too, or hot reloading would be blocked locally.
 */
final class ContentSecurityPolicy
{
    private const string RAZORPAY_SCRIPT = 'https://checkout.razorpay.com';

    private const string RAZORPAY_API = 'https://api.razorpay.com';

    private const string RAZORPAY_REPORTS = 'https://lumberjack.razorpay.com';

    private const string GOOGLE_TAG = 'https://*.googletagmanager.com';

    private const array GOOGLE_REPORTS = ['https://*.google-analytics.com', 'https://*.analytics.google.com', self::GOOGLE_TAG];

    public static function header(): string
    {
        $dev = self::viteDevOrigins();

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'", self::RAZORPAY_SCRIPT, self::RAZORPAY_API, self::GOOGLE_TAG, ...$dev['http']],
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com', ...$dev['http']],
            'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com', ...$dev['http']],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:', ...$dev['http']],
            'connect-src' => ["'self'", self::RAZORPAY_API, self::RAZORPAY_REPORTS, ...self::GOOGLE_REPORTS, ...$dev['http'], ...$dev['ws']],
            'frame-src' => ["'self'", self::RAZORPAY_API],
            'form-action' => ["'self'", self::RAZORPAY_API],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'frame-ancestors' => ["'self'"],
        ];

        return implode('; ', array_map(
            fn (string $name, array $sources): string => $name.' '.implode(' ', array_unique($sources)),
            array_keys($directives),
            $directives,
        ));
    }

    /**
     * @return array{http: array<int, string>, ws: array<int, string>}
     */
    private static function viteDevOrigins(): array
    {
        if (! Vite::isRunningHot()) {
            return ['http' => [], 'ws' => []];
        }

        $url = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');

        if (preg_match('#^https?://[^\s/;\'"]+$#i', $url) !== 1) {
            return ['http' => [], 'ws' => []];
        }

        return ['http' => [$url], 'ws' => [preg_replace('#^http#i', 'ws', $url)]];
    }

    private function __construct() {}
}
