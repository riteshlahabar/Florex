<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests;

use Florex\Customers\Support\AddressFields;
use Florex\Orders\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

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
            // The standard address. `full_address` is the Address field; house
            // and street are still accepted from a client that sends them.
            // City, district and state stay optional: an older app sends none,
            // and an address saved before the district must still be orderable.
            'house_number' => ['nullable', 'string', 'max:60'],
            'street' => ['nullable', 'string', 'max:160'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:60'],
            'district' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:60'],
            // No stricter than saving an address, so a saved one is never refused.
            'full_address' => ['nullable', 'required_without_all:house_number,street', 'string', 'max:500'],
            // Absent means online payment, the only method.
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)->only(PaymentMethod::offered())],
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
            'full_address.required_without_all' => 'Please enter the address: house or flat, building and street.',
            'payment_method.enum' => 'Orders are paid online. Please choose online payment.',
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

    /**
     * The Address field, composed for a client that still sends house and street.
     */
    public function fullAddress(): string
    {
        $given = $this->trimmedOrNull('full_address');

        return $given ?? AddressFields::compose($this->houseNumber(), $this->street());
    }

    public function houseNumber(): ?string
    {
        return $this->trimmedOrNull('house_number');
    }

    public function street(): ?string
    {
        return $this->trimmedOrNull('street');
    }

    public function city(): ?string
    {
        return $this->trimmedOrNull('city');
    }

    public function district(): ?string
    {
        return $this->trimmedOrNull('district');
    }

    public function state(): ?string
    {
        return $this->trimmedOrNull('state');
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::tryFrom((string) $this->validated('payment_method')) ?? PaymentMethod::Razorpay;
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
