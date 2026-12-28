<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Http\Requests\Concerns\AsksForProducts;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Slots for one delivery date. The date is accepted in the project format
 * (dd-mm-yyyy) so the API speaks the same dates as the rest of FLOREX.
 *
 * Whether the date is actually deliverable is rule 1 and belongs to
 * BookingRules - this only checks it is a date at all.
 */
class AvailableSlotsRequest extends FormRequest
{
    use AsksForProducts;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:'.Dates::DATE],
            ...$this->productRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => 'Please choose a delivery date.',
            'date.date_format' => 'Please give the date as dd-mm-yyyy.',
        ];
    }

    public function deliveryDate(): CarbonImmutable
    {
        return Dates::parseDate((string) $this->validated('date'));
    }
}
