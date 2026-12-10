<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Saving a delivery address.
 *
 * `user_id` is not accepted - the Action is given the authenticated customer's
 * id, so an address cannot be saved onto somebody else's account.
 *
 * The PIN is checked for shape only. An unserviceable PIN is deliberately
 * allowed to be saved: a customer may be buying for an address FLOREX will
 * reach later, and serviceability is enforced at order time.
 */
class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'min:2', 'max:100'],
            // Indian mobile numbers: 10 digits starting 6-9, optionally +91.
            'recipient_phone' => ['required', 'string', 'regex:/^(\+?91)?[6-9]\d{9}$/'],
            'pincode' => ['required', 'digits:6', 'regex:/^[1-9][0-9]{5}$/'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'full_address' => ['required', 'string', 'min:10', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Please enter the name of the person receiving the flowers.',
            'recipient_phone.required' => 'Please enter a mobile number for delivery.',
            'recipient_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'pincode.required' => 'Please enter a PIN code.',
            'pincode.digits' => 'A PIN code is 6 digits.',
            'pincode.regex' => 'Please enter a valid Indian PIN code.',
            'area.required' => 'Please enter the area or locality.',
            'full_address.required' => 'Please enter the full address.',
            'full_address.min' => 'Please give a complete address so we can find it.',
        ];
    }

    /**
     * Only the validated address fields. `user_id` can never arrive from here.
     *
     * @return array<string, mixed>
     */
    public function addressAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        // The label is optional in the app, but the column is required: a
        // blank one is saved as "Home" rather than failing the insert.
        $validated['label'] = trim((string) ($validated['label'] ?? '')) ?: 'Home';

        return array_intersect_key($validated, array_flip([
            'label', 'recipient_name', 'recipient_phone',
            'pincode', 'area', 'landmark', 'full_address', 'is_default',
        ]));
    }
}
