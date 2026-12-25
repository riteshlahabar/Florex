<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Florex\Orders\Enums\DeliveryFailureReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Why a delivery failed. Read by staff only.
 */
class RecordFailedDeliveryRequest extends FormRequest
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
            'failure_reason' => ['required', Rule::enum(DeliveryFailureReason::class)],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'failure_reason.required' => 'Please choose why the delivery failed.',
            'failure_reason.enum' => 'Please choose a reason from the list.',
            'remarks.max' => 'Keep the remarks under 500 characters.',
        ];
    }

    public function reason(): DeliveryFailureReason
    {
        return DeliveryFailureReason::from((string) $this->validated('failure_reason'));
    }

    public function remarks(): ?string
    {
        $remarks = trim((string) $this->validated('remarks'));

        return $remarks === '' ? null : $remarks;
    }
}
