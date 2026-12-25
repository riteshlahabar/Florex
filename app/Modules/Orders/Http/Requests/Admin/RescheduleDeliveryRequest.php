<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Requests\Admin;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The new date and slot of a failed delivery. Whether they can be used - date
 * window, closed day, PIN code, slot and its capacity - is the Action's check.
 */
class RescheduleDeliveryRequest extends FormRequest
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
        return [
            'delivery_date' => ['required', 'string', 'date_format:'.Dates::DATE],
            'delivery_slot_id' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_date.required' => 'Please choose the new delivery date.',
            'delivery_date.date_format' => 'Write the date as dd-mm-yyyy, e.g. 14-02-2027.',
            'delivery_slot_id.required' => 'Please choose the new delivery slot.',
            'delivery_slot_id.integer' => 'Please choose a delivery slot from the list.',
            'delivery_slot_id.min' => 'Please choose a delivery slot from the list.',
        ];
    }

    public function newDate(): CarbonImmutable
    {
        return Dates::parseDate((string) $this->validated('delivery_date'));
    }

    public function slotId(): int
    {
        return (int) $this->validated('delivery_slot_id');
    }
}
