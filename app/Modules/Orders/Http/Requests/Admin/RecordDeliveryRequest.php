<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use Closure;
use Florex\Orders\Data\DeliveryProof;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Proof of delivery: who received the order and when.
 */
class RecordDeliveryRequest extends FormRequest
{
    /** A little slack, for a computer whose clock runs fast. */
    private const int CLOCK_SLACK_MINUTES = 5;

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
            'received_by' => ['required', 'string', 'min:2', 'max:120'],
            'delivered_at' => ['bail', 'required', 'string', new IstDateTime, $this->notInTheFuture()],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'received_by.required' => 'Please enter who received the order.',
            'received_by.min' => 'Please enter the full name.',
            'received_by.max' => 'Keep the name under 120 characters.',
            'delivered_at.required' => 'Please enter when it was delivered.',
            'remarks.max' => 'Keep the remarks under 500 characters.',
        ];
    }

    public function proof(): DeliveryProof
    {
        $remarks = trim((string) $this->validated('remarks'));

        return new DeliveryProof(
            receivedBy: trim((string) $this->validated('received_by')),
            deliveredAt: Dates::parseDateTime((string) $this->validated('delivered_at')),
            remarks: $remarks === '' ? null : $remarks,
        );
    }

    private function notInTheFuture(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (Dates::parseDateTime((string) $value)->gt(now()->addMinutes(self::CLOCK_SLACK_MINUTES))) {
                $fail('The delivery time cannot be in the future.');
            }
        };
    }
}
