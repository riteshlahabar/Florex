<?php

declare(strict_types=1);

namespace App\Support\Rules;

use App\Support\Dates;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * A `dd-mm-yyyy` date - the project's date format, so an admin types what
 * every screen shows.
 */
final class IstDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            Dates::parseDate((string) $value);
        } catch (InvalidArgumentException) {
            $fail('Write the date as dd-mm-yyyy, e.g. 14-02-2027.');
        }
    }
}
