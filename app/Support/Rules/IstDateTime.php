<?php

declare(strict_types=1);

namespace App\Support\Rules;

use App\Support\Dates;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * A `dd-mm-yyyy HH:mm` value, read as IST - the project's date-time format,
 * so an admin types what every screen shows.
 */
final class IstDateTime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            Dates::parseDateTime((string) $value);
        } catch (InvalidArgumentException) {
            $fail('Write the date and time as dd-mm-yyyy HH:mm, e.g. 14-02-2027 09:00.');
        }
    }
}
