<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests;

/**
 * Applying a coupon code.
 *
 * Whether the code is valid, started, expired or within its limits is decided
 * by Offers and answered as COUPON_INVALID. This only checks it is the shape of
 * a code, so an empty submission is a field error rather than a lookup.
 */
class ApplyCouponRequest extends CartRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'code' => ['required', 'string', 'min:3', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'code.required' => 'Please enter a coupon code.',
            'code.min' => 'That coupon code is too short.',
        ];
    }

    public function code(): string
    {
        return trim((string) $this->validated('code'));
    }
}
