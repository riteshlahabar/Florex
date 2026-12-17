<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Repositories\SettingsRepository;

/**
 * The customer-safe settings map served by the public API (`/content/settings`
 * and `/content/bootstrap`). Blade reads settings through the setting() helper
 * instead, so this map can be strict.
 *
 * An allow-list, not a deny-list: a setting group added later stays private
 * until it is listed here. Mail credentials, admin alert addresses, OTP policy
 * and internal thresholds are never served.
 */
class GetSettingsAction
{
    /** @var array<int, string> */
    private const PUBLIC_GROUPS = [
        'brand', 'cart', 'checkout', 'contact', 'delivery', 'orders', 'seo', 'shop', 'social', 'topstrip',
    ];

    /** @var array<int, string> Inside a public group, but staff-only. */
    private const PRIVATE_KEYS = [
        'delivery.near_full_percent',
    ];

    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array<string, string|null>
     */
    public function handle(): array
    {
        return array_filter(
            $this->settings->all(),
            fn (string $key): bool => $this->isPublic($key),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function isPublic(string $key): bool
    {
        $group = strstr($key, '.', true);

        return $group !== false
            && in_array($group, self::PUBLIC_GROUPS, true)
            && ! in_array($key, self::PRIVATE_KEYS, true);
    }
}
