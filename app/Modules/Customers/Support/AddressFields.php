<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Illuminate\Validation\Rule;

/**
 * The one address structure for the website, the app and the admin:
 * recipient name, mobile, house/flat, building/street, area, landmark, city,
 * state and PIN.
 *
 * `full_address` is still stored, composed from house and street, so orders,
 * exports and older app versions that read or send only that line keep
 * working. An older app may still send `full_address` alone; it is accepted.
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
            'house_number' => ['nullable', 'required_without:full_address', 'string', 'max:60'],
            'street' => ['nullable', 'string', 'max:160'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:60'],
            'state' => ['nullable', 'string', 'max:60'],
            'pincode' => [
                'required', 'digits:6',
                Rule::exists('service_pincodes', 'pincode')->where('is_active', true),
            ],
            'full_address' => ['nullable', 'required_without_all:house_number,street', 'string', 'min:5', 'max:500'],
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
            'house_number.required_without' => 'Please enter the house or flat number.',
            'area.required' => 'Please enter the area or locality.',
            'pincode.required' => 'Please enter the delivery PIN code.',
            'pincode.digits' => 'A PIN code is exactly 6 digits.',
            'pincode.exists' => 'FLOREX does not deliver to this PIN code yet.',
            'full_address.required_without_all' => 'Please enter the house/flat number and street.',
            'full_address.max' => 'Please keep the address under 500 characters.',
        ];
    }

    /**
     * The address columns from validated input, with the one-line address
     * composed and Nashik / Maharashtra filled in where left blank.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function attributes(array $validated): array
    {
        $parts = array_intersect_key($validated, array_flip([
            'recipient_name', 'recipient_phone', 'house_number', 'street', 'area', 'landmark', 'city', 'state', 'pincode',
        ]));

        $composed = implode(', ', array_filter([
            trim((string) ($validated['house_number'] ?? '')),
            trim((string) ($validated['street'] ?? '')),
        ]));

        if ($composed !== '') {
            $parts['full_address'] = $composed;
        } elseif (filled($validated['full_address'] ?? null)) {
            $parts['full_address'] = trim((string) $validated['full_address']);
        }

        if (array_key_exists('pincode', $parts)) {
            $parts['city'] = filled($parts['city'] ?? null) ? $parts['city'] : AddressDefaults::CITY;
            $parts['state'] = filled($parts['state'] ?? null) ? $parts['state'] : AddressDefaults::STATE;
        }

        return $parts;
    }
}
