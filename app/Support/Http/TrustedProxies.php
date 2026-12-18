<?php

declare(strict_types=1);

namespace App\Support\Http;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * Applies `app.trusted_proxies` (env TRUSTED_PROXIES) to Laravel's
 * TrustProxies middleware. Read from config rather than env() so it still
 * works once the config is cached.
 */
final class TrustedProxies
{
    public static function configure(): void
    {
        $proxies = self::parse((string) config('app.trusted_proxies', ''));

        if ($proxies !== []) {
            TrustProxies::at($proxies === ['*'] ? '*' : $proxies);
        }
    }

    /**
     * @return array<int, string>
     */
    public static function parse(string $value): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $value)),
            fn (string $proxy): bool => $proxy !== '',
        ));
    }

    private function __construct() {}
}
