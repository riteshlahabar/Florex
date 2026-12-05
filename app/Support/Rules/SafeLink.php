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
 */
final class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $link = trim((string) $value);

        $ok = (str_starts_with($link, '/') && ! str_starts_with($link, '//'))
            || str_starts_with($link, '#')
            || preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $link) === 1;

        if (! $ok) {
            $fail('Use a page on the site such as /shop, or a full address starting with https://.');
        }
    }
}
