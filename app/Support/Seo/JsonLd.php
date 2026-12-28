<?php

declare(strict_types=1);

namespace App\Support\Seo;

/**
 * Structured data for search engines, as JSON safe to print inside a <script>.
 *
 * Product names, answers and settings are text someone typed. `<`, `>`, `&` and
 * both quotes are written as \u escapes, so no value can close the script tag or
 * start another one.
 */
final class JsonLd
{
    private const int FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    public static function encode(mixed $data): string
    {
        return json_encode($data, self::FLAGS);
    }

    /**
     * A schema.org object; empty values are left out.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function thing(string $type, array $properties): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => $type,
            ...array_filter($properties, fn (mixed $value): bool => filled($value)),
        ];
    }

    /**
     * The breadcrumb trail of a page, home first.
     *
     * @param  array<int, array{0: string, 1: string}>  $crumbs  name and URL
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $crumbs): array
    {
        $items = [];

        foreach ([['Home', route('home')], ...$crumbs] as $index => [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $name, 'item' => $url];
        }

        return self::thing('BreadcrumbList', ['itemListElement' => $items]);
    }

    private function __construct() {}
}
