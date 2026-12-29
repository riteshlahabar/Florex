<?php

declare(strict_types=1);

namespace App\Support\Seo;

/**
 * Pages that belong to one visitor, or that hold no content of their own. They
 * are `noindex` and are not in the sitemap. The list is here and nowhere else.
 */
final class PrivatePages
{
    /** Route names, with `*` as a wildcard. */
    public const array ROUTES = [
        'account.*', 'cart', 'checkout', 'order.*', 'login', 'login.*', 'register',
        'product.review', 'product.question', 'product.report', 'search',
        'marketing.*',
    ];

    public static function isPrivate(): bool
    {
        return request()->route() === null || request()->routeIs(...self::ROUTES);
    }

    private function __construct() {}
}
