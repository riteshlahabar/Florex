<?php

declare(strict_types=1);

namespace Florex\Delivery\Rules;

use Closure;
use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Repositories\IndiaPincodeRepository;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An imported service-area row names a place India Post knows: a state for a
 * State row, a city in that state for a City row. Set on the `type` column,
 * because the check needs the row's other columns.
 */
final class KnownServicePlace implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private readonly IndiaPincodeRepository $directory) {}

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
        $state = trim((string) ($this->data['state'] ?? ''));
        $city = trim((string) ($this->data['city'] ?? ''));

        if ($value === ServiceAreaType::State->label() && ! $this->directory->hasState($state)) {
            $fail('That state is not in the India Post list.');
        }

        if ($value === ServiceAreaType::City->label() && ! $this->directory->hasDistrict($state, $city)) {
            $fail('That city and state are not in the India Post list.');
        }
    }
}
