<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin declining a customer's cancellation request; the order goes ahead
 * and the customer is told why.
 */
class DeclineCancellationRequest extends FormRequest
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
            'decline_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decline_reason.required' => 'Tell the customer why the order goes ahead.',
            'decline_reason.min' => 'Give the customer a usable reason.',
            'decline_reason.max' => 'Keep the reason under 500 characters.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->validated('decline_reason'));
    }
}
