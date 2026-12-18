<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Customers\Models\Address;
use Illuminate\Validation\Rule;

/**
 * The standard address: Address, Area / Locality, City / Village, Landmark,
 * District, State, PIN code - all required but the landmark.
 *
 * "Address" (house, building and street together) is `full_address`. The old
 * `house_number` and `street` inputs are still accepted and composed into it,
 * and their columns are kept, but no screen asks for or shows them.
 *
 * `rules()` is what the API accepts. An app built before the format sends no
 * city, district or state, so they may be absent there - but a district that
 * is sent must not be blank. `standardRules()` is the website's full set.
 * The PIN must be one FLOREX delivers to.
 */
final class AddressFields
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'min:2', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^(\+?91)?[6-9]\d{9}$/'],
            'house_number' => ['nullable', 'string', 'max:60'],
            'street' => ['nullable', 'string', 'max:160'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:60'],
            'district' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'state' => ['nullable', 'string', 'max:60'],
            'pincode' => [
                'required', 'digits:6',
                Rule::exists('service_pincodes', 'pincode')->where('is_active', true),
            ],
            'full_address' => ['nullable', 'required_without_all:house_number,street', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * Every field of the standard address, for a form that shows them all.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function standardRules(): array
    {
        return [
            ...self::rules(),
            'city' => ['required', 'string', 'min:2', 'max:60'],
            'district' => ['required', 'string', 'min:2', 'max:80'],
            'state' => ['required', 'string', 'min:2', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'recipient_name.required' => 'Please enter the name of the person receiving the flowers.',
            'recipient_phone.required' => 'Please enter a mobile number for delivery.',
            'recipient_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'area.required' => 'Please enter the area or locality.',
            'city.required' => 'Please enter the city or village.',
            'district.required' => 'Please enter the district.',
            'state.required' => 'Please enter the state.',
            'pincode.required' => 'Please enter the delivery PIN code.',
            'pincode.digits' => 'A PIN code is exactly 6 digits.',
            'pincode.exists' => 'FLOREX does not deliver to this PIN code yet.',
            'full_address.required_without_all' => 'Please enter the address: house or flat, building and street.',
            'full_address.min' => 'Please enter the full address: house or flat, building and street.',
            'full_address.max' => 'Please keep the address under 500 characters.',
        ];
    }

    /**
     * The address columns from validated input, with the Address composed for
     * a client that still sends house and street.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function attributes(array $validated): array
    {
        $parts = array_intersect_key($validated, array_flip([
            'recipient_name', 'recipient_phone', 'house_number', 'street', 'area', 'landmark', 'city', 'district', 'state', 'pincode',
        ]));

        $given = trim((string) ($validated['full_address'] ?? ''));
        $address = $given !== ''
            ? $given
            : self::compose($validated['house_number'] ?? null, $validated['street'] ?? null);

        if ($address !== '') {
            $parts['full_address'] = $address;
        }

        return $parts;
    }

    public static function compose(?string $houseNumber, ?string $street): string
    {
        return implode(', ', array_filter([trim((string) $houseNumber), trim((string) $street)]));
    }

    /**
     * House and street of an address saved with them, while they still say what
     * its Address says. Once the Address is edited the old columns keep their
     * values, but are no longer reported as current.
     *
     * @return array{house_number: string|null, street: string|null}
     */
    public static function legacyParts(Address $address): array
    {
        $isCurrent = self::compose($address->house_number, $address->street) === trim((string) $address->full_address);

        return [
            'house_number' => $isCurrent ? $address->house_number : null,
            'street' => $isCurrent ? $address->street : null,
        ];
    }
}
