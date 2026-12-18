<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The coupon box at checkout. Only the shape of a code is checked here; Offers
 * decides whether the code is valid. The rest of the checkout form is posted
 * with it and comes back as old input, so nothing already chosen is lost.
 */
class CheckoutCouponRequest extends FormRequest
{
    protected $redirectRoute = 'checkout';

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['coupon_code' => ['required', 'string', 'min:3', 'max:40']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'coupon_code.required' => 'Please enter a coupon code.',
            'coupon_code.min' => 'That coupon code is too short.',
            'coupon_code.max' => 'That coupon code is too long.',
        ];
    }

    public function code(): string
    {
        return trim((string) $this->validated('coupon_code'));
    }
}
