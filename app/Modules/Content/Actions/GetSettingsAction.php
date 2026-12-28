<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\IntroCopy;
use Florex\Payments\Support\PaymentWording;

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
        IntroCopy::GROUP, 'brand', 'cart', 'checkout', 'contact', 'delivery', 'orders', 'questions', 'seo', 'shop', 'social', 'topstrip',
    ];

    /** @var array<int, string> Inside a public group, but staff-only. */
    private const PRIVATE_KEYS = [
        'delivery.near_full_percent',
    ];

    /** @var array<int, string> Image paths, served as absolute URLs: the app cannot resolve a relative one. */
    private const IMAGE_KEYS = ['brand.logo', 'brand.favicon', 'seo.share_image', ...IntroCopy::IMAGE_KEYS];

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly PaymentWording $paymentWording,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function handle(): array
    {
        $settings = array_filter(
            $this->settings->all(),
            fn (string $key): bool => $this->isPublic($key),
            ARRAY_FILTER_USE_KEY,
        );

        if (isset($settings[PaymentWording::NOTICE_SETTING])) {
            $settings[PaymentWording::NOTICE_SETTING] = $this->paymentWording->notice();
        }

        foreach (self::IMAGE_KEYS as $key) {
            if (filled($settings[$key] ?? null)) {
                $settings[$key] = asset($settings[$key]);
            }
        }

        return $settings;
    }

    private function isPublic(string $key): bool
    {
        $group = strstr($key, '.', true);

        return $group !== false
            && in_array($group, self::PUBLIC_GROUPS, true)
            && ! in_array($key, self::PRIVATE_KEYS, true);
    }
}
