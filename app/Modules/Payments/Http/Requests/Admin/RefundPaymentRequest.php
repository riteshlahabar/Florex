<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Requests\Admin;

use Florex\Admin\Enums\AdminAbility;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Staff returning a payment. There is no amount to type: it is always all that
 * is left of the recorded payment.
 */
class RefundPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(AdminAbility::RefundPayments) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'refund_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'refund_reason.required' => 'Give a reason for the refund.',
            'refund_reason.min' => 'Give a usable reason for the refund.',
            'refund_reason.max' => 'Keep the reason under 500 characters.',
        ];
    }

    public function reason(): string
    {
        return trim((string) $this->validated('refund_reason'));
    }
}
