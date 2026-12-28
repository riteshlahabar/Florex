<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Rules\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * One slot to close on one date, from the delivery calendar.
 */
final class CloseSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'string', new IstDate],
            'delivery_slot_id' => ['required', 'integer', 'exists:delivery_slots,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Choose the date to close the slot on.',
            'delivery_slot_id.required' => 'Choose the slot to close.',
            'delivery_slot_id.integer' => 'Choose the slot to close.',
            'delivery_slot_id.exists' => 'That slot no longer exists. Reload the calendar.',
        ];
    }

    public function closedDate(): CarbonImmutable
    {
        return Dates::parseDate((string) $this->validated('date'));
    }

    public function slotId(): int
    {
        return (int) $this->validated('delivery_slot_id');
    }
}
