<?php

declare(strict_types=1);

namespace Florex\Content\Support;

/**
 * Whether and how Google Analytics 4 runs. It is off until an admin enters a
 * measurement ID in Settings > Google Analytics.
 */
final class GoogleAnalytics
{
    public const string ID_SETTING = 'analytics.ga4_id';

    /** Also the validation rule, so nothing else can be saved or printed. */
    public const string ID_PATTERN = '/^G-[A-Z0-9]{4,20}$/D';

    /**
     * The words of the consent bar; each is an `analytics.*` setting.
     *
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'consent_text' => 'May we use Google Analytics cookies to see how the shop is used? No name, phone or email is sent.',
        'consent_accept' => 'ACCEPT',
        'consent_decline' => 'NO, THANKS',
        'consent_change' => 'Cookie choice',
    ];

    /**
     * Pages it never runs on: they are about one person.
     */
    private const array EXCLUDED_ROUTES = ['account.*', 'login', 'login.*', 'register', 'product.report'];

    public static function id(): ?string
    {
        $id = (string) setting(self::ID_SETTING);

        return preg_match(self::ID_PATTERN, $id) === 1 ? $id : null;
    }

    public static function runsHere(): bool
    {
        return request()->route() !== null
            && ! request()->routeIs(...self::EXCLUDED_ROUTES)
            && self::id() !== null;
    }

    public static function text(string $key): string
    {
        return setting('analytics.'.$key) ?: (self::DEFAULTS[$key] ?? '');
    }

    /**
     * What to report instead of the real address and title, where those hold an
     * order number or what the visitor typed.
     *
     * @return array{path: string, title: string}|null
     */
    public static function mask(): ?array
    {
        return match (true) {
            request()->routeIs('order.*') => ['path' => '/order/success', 'title' => 'Order received'],
            request()->routeIs('search') => ['path' => '/search', 'title' => 'Search'],
            default => null,
        };
    }

    private function __construct() {}
}
