<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Web;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Orders\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The website's "Place order": a saved address, a date and slot, a payment
 * method and the total the customer was shown. Everything else - PIN, slot
 * capacity, stock, prices, minimum order - is re-checked by PlaceOrderAction.
 */
class PlaceWebOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'slot_id' => ['required', 'integer'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'expected_total_paise' => ['required', 'integer', 'min:0'],
            'special_instructions' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'address_id.required' => 'Choose a delivery address.',
            'delivery_date.required' => 'Choose a delivery date.',
            'slot_id.required' => 'Choose a delivery time slot.',
            'payment_method.required' => 'Choose how you would like to pay.',
        ];
    }

    public function deliveryDate(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->validated('delivery_date'), Dates::TIMEZONE);
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from((string) $this->validated('payment_method'));
    }
}
