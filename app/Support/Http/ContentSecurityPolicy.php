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
 * - connect / form-action: 'self' only;
 * - object-src 'none', base-uri 'self', frame-ancestors 'self' - no plugins,
 *   no <base> hijack, no framing by other sites.
 *
 * While `npm run dev` runs, the Vite dev server's origin (and its websocket)
 * is allowed too, or hot reloading would be blocked locally.
 */
final class ContentSecurityPolicy
{
    public static function header(): string
    {
        $dev = self::viteDevOrigins();

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'", ...$dev['http']],
            'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com', ...$dev['http']],
            'font-src' => ["'self'", 'data:', 'https://fonts.gstatic.com', ...$dev['http']],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:', ...$dev['http']],
            'connect-src' => ["'self'", ...$dev['http'], ...$dev['ws']],
            'form-action' => ["'self'"],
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
