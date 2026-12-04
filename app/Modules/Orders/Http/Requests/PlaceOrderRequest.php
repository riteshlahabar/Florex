<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests;

/**
 * Placing the order.
 *
 * The recipient details are sent as values, not as an address id, because the
 * order snapshots them - editing or deleting the saved address later must not
 * rewrite order history. The client reads them from `GET /addresses` and sends
 * them through.
 *
 * `expected_total_paise` is **required here**, though the Action accepts null.
 * Null means "skip the check", and the check is what stops a price that moved
 * between the quote and the pay button being charged silently - a rule 3
 * problem, since prepaid means the customer must have agreed to the amount. The
 * API therefore never skips it: send the `expected_total_paise` from the quote.
 */
class PlaceOrderRequest extends QuoteOrderRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),

            'recipient_name' => ['required', 'string', 'min:2', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^(\+?91)?[6-9]\d{9}$/'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'full_address' => ['required', 'string', 'min:10', 'max:500'],
            'special_instructions' => ['nullable', 'string', 'max:500'],

            'expected_total_paise' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'recipient_name.required' => 'Please enter the name of the person receiving the flowers.',
            'recipient_phone.required' => 'Please enter a mobile number for delivery.',
            'recipient_phone.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'area.required' => 'Please enter the area or locality.',
            'full_address.required' => 'Please enter the full delivery address.',
            'full_address.min' => 'Please give a complete address so we can find it.',
            'expected_total_paise.required' => 'Please review the order total and try again.',
        ];
    }

    public function recipientName(): string
    {
        return trim((string) $this->validated('recipient_name'));
    }

    public function recipientPhone(): string
    {
        return trim((string) $this->validated('recipient_phone'));
    }

    public function area(): string
    {
        return trim((string) $this->validated('area'));
    }

    public function landmark(): ?string
    {
        return $this->trimmedOrNull('landmark');
    }

    public function fullAddress(): string
    {
        return trim((string) $this->validated('full_address'));
    }

    public function specialInstructions(): ?string
    {
        return $this->trimmedOrNull('special_instructions');
    }

    public function expectedTotalPaise(): int
    {
        return (int) $this->validated('expected_total_paise');
    }

    private function trimmedOrNull(string $key): ?string
    {
        $value = $this->validated($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
