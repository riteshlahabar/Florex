<?php

declare(strict_types=1);

namespace Florex\Content\Support;

/**
 * FLOREX's social pages from the `social.*` settings. A blank link, or one that
 * is not a web address, is left out.
 */
final class SocialLinks
{
    /** @var array<string, string> platform => name */
    private const array PLATFORMS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'youtube' => 'YouTube',
    ];

    /**
     * @return array<string, array{name: string, url: string}> keyed by platform
     */
    public static function all(): array
    {
        $links = [];

        foreach (self::PLATFORMS as $platform => $name) {
            $url = trim((string) setting('social.'.$platform));

            if (preg_match('#^https?://[^\s]+$#i', $url) === 1) {
                $links[$platform] = ['name' => $name, 'url' => $url];
            }
        }

        return $links;
    }

    private function __construct() {}
}
