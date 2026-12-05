<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit a delivery address.
 *
 * The PIN code's shape is validated here; whether FLOREX actually delivers to
 * it is decided by CheckServiceabilityAction inside CreateAddressAction, and
 * again at order placement. A six-digit number is not a serviceable one.
 */
class AddressRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'pincode' => ['required', 'string', 'digits:6'],
            'area' => ['required', 'string', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'full_address' => ['required', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Give this address a name, for example Home or Office.',
            'recipient_name.required' => 'Please enter who the flowers are for.',
            'recipient_phone.required' => 'Please enter a contact number for delivery.',
            'recipient_phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'pincode.required' => 'Please enter the delivery PIN code.',
            'pincode.digits' => 'A PIN code is exactly 6 digits.',
            'area.required' => 'Please enter the area or locality.',
            'full_address.required' => 'Please enter the full delivery address.',
            'full_address.max' => 'Please keep the address under 500 characters.',
        ];
    }

    /**
     * The attributes the Action may write. Taken from validated input only, so
     * no extra field posted into the form can reach a model.
     *
     * A field the form did not send is **absent from the array**, not
     * defaulted - `UpdateAddressAction` writes whatever it is given, so an
     * absent key means "leave it alone".
     *
     * That matters for `is_default` specifically. An unchecked checkbox sends
     * nothing at all, and this used to turn that into `false`, which meant
     * editing the default address demoted it: a customer fixing a typo in
     * their default address ended up with no default at all. It also diverged
     * from the API's `StoreAddressRequest`, which has always intersected
     * rather than defaulted - so the same edit behaved differently on the two
     * clients, which is the thing CLAUDE.md puts shared Actions in place to
     * prevent.
     *
     * Promoting an address is `SetDefaultAddressAction`'s job, and demoting
     * one happens by promoting another in the same transaction. Neither is
     * something an omitted form field should do.
     *
     * @return array<string, mixed>
     */
    public function addressAttributes(): array
    {
        return array_intersect_key($this->validated(), array_flip([
            'label', 'recipient_name', 'recipient_phone',
            'pincode', 'area', 'landmark', 'full_address', 'is_default',
        ]));
    }
}
