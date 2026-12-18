<?php

declare(strict_types=1);

namespace App\Support\Html;

/**
 * The browser tab title: the page's own title, then " | <brand>" once.
 *
 * Admin-entered meta titles often carry the brand already ("Roses | FLOREX"),
 * so the suffix is added only when the title does not name the brand.
 */
final class PageTitle
{
    public static function make(?string $title, ?string $brand, ?string $fallback): string
    {
        $title = trim((string) $title);
        $brand = trim((string) $brand);

        if ($title === '') {
            return (string) $fallback;
        }

        if ($brand === '' || mb_stripos($title, $brand) !== false) {
            return $title;
        }

        return $title.' | '.$brand;
    }
}
