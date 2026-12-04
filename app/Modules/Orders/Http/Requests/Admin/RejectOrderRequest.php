<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rejecting an order under business rule 5.
 *
 * The reason is **required**. The customer has already paid and is told why
 * their order could not be accepted - "we could not accept this order" with no
 * reason is worse than no message at all, and the column exists precisely so
 * the explanation survives.
 */
class RejectOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Please give a reason - the customer is told this.',
            'reason.min' => 'Please give the customer a usable reason.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->validated('reason'));
    }
}
