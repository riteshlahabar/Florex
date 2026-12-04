<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for every cart call.
 *
 * Cart building is open to guests, so there is no authorization to assert - the
 * cart is identified by the bearer token or by the X-Cart-Token header, and
 * CartResolver decides which.
 *
 * `pincode` is optional on all of them: with one, the totals preview includes
 * the delivery charge for that PIN; without one, it does not. It is never
 * stored on the cart.
 */
class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'pincode' => ['nullable', 'digits:6', 'regex:/^[1-9][0-9]{5}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pincode.digits' => 'A PIN code is 6 digits.',
            'pincode.regex' => 'Please enter a valid Indian PIN code.',
        ];
    }

    public function pincode(): ?string
    {
        $pincode = $this->validated('pincode');

        return is_string($pincode) && $pincode !== '' ? $pincode : null;
    }
}
