<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\Address;
use Florex\Customers\Support\AddressDefaults;
use Florex\Delivery\Actions\FindPincodePlaceAction;

/**
 * Fills in the city, district and state a client left out - an app built
 * before the standard address format sends none of them.
 *
 * What was sent always wins. Otherwise the saved address's own value is kept
 * while its PIN is unchanged, then the PIN directory answers. A district
 * nobody knows stays null rather than being guessed.
 */
class CompleteAddressPlaceAction
{
    public function __construct(private readonly FindPincodePlaceAction $findPlace) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function handle(array $attributes, ?Address $saved = null): array
    {
        $pincode = (string) ($attributes['pincode'] ?? '');

        if ($pincode === '') {
            return $attributes;
        }

        $known = $saved?->pincode === $pincode ? $saved : null;
        $place = $this->findPlace->handle($pincode);

        return [
            ...$attributes,
            'city' => $this->first($attributes['city'] ?? null, $known?->city, AddressDefaults::CITY),
            'district' => $this->first($attributes['district'] ?? null, $known?->district, $place['district']),
            'state' => $this->first($attributes['state'] ?? null, $known?->state, $place['state'], AddressDefaults::STATE),
        ];
    }

    private function first(?string ...$candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (filled($candidate)) {
                return trim($candidate);
            }
        }

        return null;
    }
}
