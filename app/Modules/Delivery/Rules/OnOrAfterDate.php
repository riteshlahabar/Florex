<?php

declare(strict_types=1);

namespace Florex\Delivery\Rules;

use App\Support\Dates;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * A dd-mm-yyyy date that is on or after another dd-mm-yyyy field of the same
 * row. Passes when either is empty or unreadable - those have their own
 * rules. (Laravel's `after_or_equal` reads an empty other field as a literal
 * date and fails.)
 */
final class OnOrAfterDate implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private readonly string $otherField, private readonly string $message) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $other = trim((string) ($this->data[$this->otherField] ?? ''));

        if ($other === '' || trim((string) $value) === '') {
            return;
        }

        try {
            if (Dates::parseDate(trim((string) $value))->lt(Dates::parseDate($other))) {
                $fail($this->message);
            }
        } catch (InvalidArgumentException) {
            return;
        }
    }
}
