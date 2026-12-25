<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Who an order is given to. Whether that person can take it now is
 * GetAssignableStaffAction's check, made inside the transaction.
 */
class AssignDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['delivery_staff_id' => ['required', 'integer', 'min:1']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_staff_id.required' => 'Please choose a delivery person.',
            'delivery_staff_id.integer' => 'Please choose a delivery person from the list.',
            'delivery_staff_id.min' => 'Please choose a delivery person from the list.',
        ];
    }

    public function staffId(): int
    {
        return (int) $this->validated('delivery_staff_id');
    }
}
