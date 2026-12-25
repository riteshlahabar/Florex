<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

/**
 * Several orders for one person, from the deliveries screen. At most the 100 a
 * page of the list can show.
 */
class AssignManyDeliveriesRequest extends AssignDeliveryRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'orders' => ['required', 'array', 'max:100'],
            'orders.*' => ['string', 'distinct', 'regex:/^FX[0-9]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'orders.required' => 'Tick at least one order in the list below.',
            'orders.array' => 'Tick at least one order in the list below.',
            'orders.max' => 'Assign up to 100 orders at a time.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function orderNumbers(): array
    {
        return array_values((array) $this->validated('orders'));
    }
}
