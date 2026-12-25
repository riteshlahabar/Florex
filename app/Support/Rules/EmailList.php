<?php

declare(strict_types=1);

namespace App\Support\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One or more email addresses separated by commas. Each is held to the same
 * check SendAdminAlertAction applies when it sends, so an address that saves
 * is an address that is used.
 */
final class EmailList implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (explode(',', is_string($value) ? $value : '') as $email) {
            if (filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
                $fail(trim($email) === ''
                    ? 'Enter email addresses separated by single commas, such as a@florex.in, b@florex.in.'
                    : '"'.trim($email).'" is not a valid email address. Separate several addresses with commas.');

                return;
            }
        }
    }
}
