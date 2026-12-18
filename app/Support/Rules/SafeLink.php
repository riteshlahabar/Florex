<?php

declare(strict_types=1);

namespace App\Support\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A link an admin types for a button or menu item: a site path (`/shop`),
 * an anchor, or an absolute http(s) URL. Anything with another scheme -
 * `javascript:`, `data:` - would run in a customer's browser, and a
 * protocol-relative `//host` leaves the site while looking like a path.
 *
 * Browsers read a backslash as a slash and silently drop tabs and newlines
 * inside a URL, so `/\evil.com` and `/<tab>/evil.com` are `//evil.com` in
 * disguise. A link may therefore contain no backslash and no whitespace or
 * control character at all.
 */
final class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isSafe(trim((string) $value))) {
            $fail('Use a page on the site such as /shop, or a full address starting with https://.');
        }
    }

    public static function isSafe(string $link): bool
    {
        if ($link === '' || str_contains($link, '\\') || preg_match('/[\s\x00-\x1F\x7F]/u', $link) === 1) {
            return false;
        }

        return (str_starts_with($link, '/') && ! str_starts_with($link, '//'))
            || str_starts_with($link, '#')
            || preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $link) === 1;
    }
}
