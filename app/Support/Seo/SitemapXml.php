<?php

declare(strict_types=1);

namespace App\Support\Seo;

/**
 * The sitemap file: one <url> for each address, with its last change if known.
 */
final class SitemapXml
{
    /**
     * @param  array<string, string|null>  $urls  address => last change (W3C date), or null
     */
    public static function render(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $address => $changed) {
            $xml .= '<url><loc>'.self::escape($address).'</loc>'
                .($changed === null ? '' : '<lastmod>'.self::escape($changed).'</lastmod>')
                ."</url>\n";
        }

        return $xml.'</urlset>'."\n";
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function __construct() {}
}
