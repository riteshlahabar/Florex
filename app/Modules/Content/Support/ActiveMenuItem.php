<?php

declare(strict_types=1);

namespace Florex\Content\Support;

/**
 * Which header link is the current page: the first whose path is the request's
 * path. Query strings are ignored (/shop?page=2 is still Shop), a link to
 * another site never matches, and only one link is ever active, even if two
 * rows point at the same page.
 */
final class ActiveMenuItem
{
    /**
     * @param  iterable<int|string, object>  $items  menu items with a `url`
     */
    public static function key(iterable $items, string $requestPath, string $requestHost): int|string|null
    {
        $current = self::normalise($requestPath);

        foreach ($items as $key => $item) {
            $url = (string) ($item->url ?? '');
            $host = parse_url($url, PHP_URL_HOST);

            if (is_string($host) && strcasecmp($host, $requestHost) !== 0) {
                continue;
            }

            $path = parse_url($url, PHP_URL_PATH);

            if (is_string($path) && self::normalise($path) === $current) {
                return $key;
            }
        }

        return null;
    }

    private static function normalise(string $path): string
    {
        return '/'.trim($path, '/');
    }
}
