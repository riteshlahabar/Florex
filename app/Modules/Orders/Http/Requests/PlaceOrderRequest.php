<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests;

use Florex\Customers\Support\AddressDefaults;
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
            // The structured address (house, street, area, landmark, city,
            // state, PIN). An older app that sends only full_address still works.
            'house_number' => ['nullable', 'required_without:full_address', 'string', 'max:60'],
            'street' => ['nullable', 'required_without:full_address', 'string', 'max:160'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'landmark' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:60'],
            'state' => ['nullable', 'string', 'max:60'],
            'full_address' => ['nullable', 'required_without_all:house_number,street', 'string', 'min:10', 'max:500'],
            // Absent means online payment - what every app built before COD sends.
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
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
            'full_address.required_without_all' => 'Please enter the house/flat number and street.',
            'house_number.required_without' => 'Please enter the house or flat number.',
            'street.required_without' => 'Please enter the building or street.',
            'payment_method.enum' => 'Choose online payment or cash on delivery.',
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

    /**
     * The one-line address every order still carries: the customer's own line
     * from an older app, otherwise composed from the parts.
     */
    public function fullAddress(): string
    {
        $given = $this->trimmedOrNull('full_address');

        return $given ?? implode(', ', array_filter([$this->houseNumber(), $this->street()]));
    }

    public function houseNumber(): ?string
    {
        return $this->trimmedOrNull('house_number');
    }

    public function street(): ?string
    {
        return $this->trimmedOrNull('street');
    }

    public function city(): string
    {
        return $this->trimmedOrNull('city') ?? AddressDefaults::CITY;
    }

    public function state(): string
    {
        return $this->trimmedOrNull('state') ?? AddressDefaults::STATE;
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
