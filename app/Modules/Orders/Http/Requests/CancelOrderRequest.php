<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A customer cancelling their own order.
 *
 * `by_admin` is deliberately not accepted. The Action takes that flag to skip
 * the cancellation cutoff, and a client-supplied one would let any customer
 * cancel past the deadline - the controller always passes false.
 */
class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => 'Please keep the reason under 300 characters.',
        ];
    }

    public function reason(): ?string
    {
        $reason = $this->validated('reason');

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }
}
