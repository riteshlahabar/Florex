<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A dry run before payment: re-prices the cart, applies the coupon and adds the
 * delivery charge for the PIN, writing nothing.
 *
 * Whether the PIN is serviceable, the date eligible (rule 1) and the slot still
 * open (rule 4) are all decided inside the Action and answered as
 * PIN_NOT_SERVICEABLE, DATE_NOT_ELIGIBLE or SLOT_UNAVAILABLE. This checks
 * shapes only - a date that is merely well-formed is not yet a deliverable one.
 */
class QuoteOrderRequest extends FormRequest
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
            'pincode' => ['required', 'digits:6', 'regex:/^[1-9][0-9]{5}$/'],
            'delivery_date' => ['required', 'date_format:'.Dates::DATE],
            'delivery_slot_id' => ['required', 'integer', 'exists:delivery_slots,id'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pincode.required' => 'Please enter the delivery PIN code.',
            'pincode.digits' => 'A PIN code is 6 digits.',
            'pincode.regex' => 'Please enter a valid Indian PIN code.',
            'delivery_date.required' => 'Please choose a delivery date.',
            'delivery_date.date_format' => 'Please give the date as dd-mm-yyyy.',
            'delivery_slot_id.required' => 'Please choose a delivery time slot.',
            'delivery_slot_id.exists' => 'That delivery slot is no longer offered.',
        ];
    }

    public function pincode(): string
    {
        return (string) $this->validated('pincode');
    }

    public function deliveryDate(): CarbonImmutable
    {
        return Dates::parseDate((string) $this->validated('delivery_date'));
    }

    public function deliverySlotId(): int
    {
        return (int) $this->validated('delivery_slot_id');
    }

    public function couponCode(): ?string
    {
        $code = $this->validated('coupon_code');

        return is_string($code) && trim($code) !== '' ? trim($code) : null;
    }
}
