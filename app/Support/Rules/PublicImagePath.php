<?php

declare(strict_types=1);

namespace App\Support\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An image path the storefront passes to `asset()` - a media-library path
 * (`uploads/media/...`) or a seeded one (`images/florex/...`).
 *
 * Relative, no `..`, no scheme and an image extension: the value is printed
 * into an `src` attribute on every page, so it must not be able to name a
 * URL off the site or a file outside public/.
 */
final class PublicImagePath implements ValidationRule
{
    private const PATTERN = '#^(?!/)(?!.*\.\.)[A-Za-z0-9/_.-]+\.(jpe?g|png|webp|gif)$#i';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('Use an image path from the media library, e.g. uploads/media/2026/12/rose.webp.');
        }
    }
}
