<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An admin refunding an online payment that landed after its order expired or was
 * cancelled.
 */
class LatePaymentRefundRequest extends FormRequest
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
            'late_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'late_reason.required' => 'Give a reason for the refund.',
            'late_reason.min' => 'Give a usable reason for the refund.',
            'late_reason.max' => 'Keep the reason under 500 characters.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->validated('late_reason'));
    }
}
