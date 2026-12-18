<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin cancelling an order, which is also how a customer's cancellation
 * request is approved. The customer is told the reason.
 */
class CancelOrderRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Give the customer a reason for the cancellation.',
            'reason.min' => 'Give the customer a usable reason for the cancellation.',
            'reason.max' => 'Keep the reason under 500 characters.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->validated('reason'));
    }
}
