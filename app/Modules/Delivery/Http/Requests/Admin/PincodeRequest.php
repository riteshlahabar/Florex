<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A serviceable PIN code.
 *
 * `attributes()` **intersects** rather than spreading the validated array. An
 * unchecked checkbox submits nothing, so a spread would turn "field absent"
 * into `false` and silently deactivate a PIN on an unrelated edit - the exact
 * bug the storefront's address form shipped with. Absent means unchanged.
 */
class PincodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'pincode' => [
                'required', 'digits:6', 'regex:/^[1-9][0-9]{5}$/',
                // One row per PIN: two rows for the same PIN would make
                // "is this serviceable" depend on which one was read.
                Rule::unique('service_pincodes', 'pincode')->ignore($this->route('pincode')),
            ],
            'area_name' => ['required', 'string', 'min:2', 'max:120'],
            // Null is meaningful: it falls back to the delivery.default_charge_paise
            // setting rather than meaning free delivery.
            'delivery_charge_paise' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pincode.required' => 'Please enter a PIN code.',
            'pincode.digits' => 'A PIN code is 6 digits.',
            'pincode.regex' => 'Please enter a valid Indian PIN code.',
            'pincode.unique' => 'That PIN code is already on the list.',
            'area_name.required' => 'Please name the area, so staff can recognise it.',
            'delivery_charge_paise.min' => 'A delivery charge cannot be negative.',
        ];
    }

    /**
     * Named `pincodeAttributes`, not `attributes`: FormRequest::attributes() is
     * Laravel's hook for custom validation attribute names, and overriding it
     * with a different meaning breaks every message that uses one. Same family
     * as naming an accessor `date()` or `json()`.
     *
     * @return array<string, mixed>
     */
    public function pincodeAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = [
            'pincode' => $this->pincodeValue(),
            'area_name' => $this->areaName(),
        ];

        if (array_key_exists('delivery_charge_paise', $validated)) {
            $attributes['delivery_charge_paise'] = $this->chargePaise();
        }

        // The toggle is read explicitly, and only when the form actually
        // carried it, so an edit form that omits it leaves the flag alone.
        if ($this->has('is_active')) {
            $attributes['is_active'] = $this->boolean('is_active');
        }

        return $attributes;
    }

    /*
     * Typed accessors, one per field.
     *
     * The type is declared at the **boundary**, not only at the persistence
     * cast, and that distinction is worth the extra methods. A browser submits
     * everything as a string, and the `integer` validation rule accepts "7500"
     * without converting it - so a raw validated value reaches the model as a
     * string and `MoneyCast` throws from inside Eloquent. That presents as a
     * 500 several layers from the cause.
     *
     * With the cast here it cannot happen; and if one is ever removed, the
     * declared return type fails at the request with the method named, rather
     * than deep in a model. Both are 500s - only one says where to look.
     *
     * `pincodeValue()` rather than `pincode()`: a `pincode()` accessor would be
     * fine today, but names that match a field are how accessors drift into
     * colliding with inherited methods, and this class is the one that already
     * shipped an `attributes()` collision.
     */

    public function pincodeValue(): string
    {
        return (string) $this->validated('pincode');
    }

    public function areaName(): string
    {
        return trim((string) $this->validated('area_name'));
    }

    /**
     * Null means "use the settings default" and is deliberately not 0, which
     * means free delivery.
     */
    public function chargePaise(): ?int
    {
        $charge = $this->validated('delivery_charge_paise');

        return ($charge === null || $charge === '') ? null : (int) $charge;
    }
}
