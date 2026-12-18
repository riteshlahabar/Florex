<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Requests\Admin;

use App\Support\Dates;
use App\Support\Rules\IstDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

/**
 * A delivery slot - rule 4's configuration: the dates it runs on (optional;
 * none means every day), its From - To time and its capacity.
 *
 * The label and the order shown are not fields: SaveSlotAction derives both
 * from the times. New slots start Active; the row switch turns one off.
 */
class SlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'available_from' => ['nullable', 'string', new IstDate],
            'available_until' => ['nullable', 'string', new IstDate],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            // Zero is allowed and meaningful: it closes a slot to new bookings
            // without hiding it from orders already in it.
            'capacity' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_time.required' => 'Please enter the From time.',
            'start_time.date_format' => 'Please enter the From time as HH:MM, e.g. 09:00.',
            'end_time.required' => 'Please enter the To time.',
            'end_time.date_format' => 'Please enter the To time as HH:MM, e.g. 12:00.',
            'end_time.after' => 'The To time must be after the From time.',
            'capacity.required' => 'Please set how many orders this slot can take.',
            'capacity.integer' => 'Capacity is a whole number.',
            'capacity.min' => 'Capacity cannot be negative. Use 0 to stop new bookings.',
            'capacity.max' => 'Capacity can be at most 1000 orders.',
        ];
    }

    /**
     * The date checks the rules cannot express on dd-mm-yyyy strings: To on
     * or after From, and - when adding a slot - From not in the past.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $from = $this->dateOrNull('available_from');
            $until = $this->dateOrNull('available_until');

            if ($from !== null && $this->route('slot') === null && $from->lt(Dates::today())) {
                $validator->errors()->add('available_from', 'The From date cannot be in the past.');
            }

            if ($from !== null && $until !== null && $until->lt($from)) {
                $validator->errors()->add('available_until', 'The To date must be on or after the From date.');
            }
        });
    }

    /**
     * @return array{start_time: string, end_time: string, available_from: string|null, available_until: string|null, capacity: int}
     */
    public function slotAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        return [
            'start_time' => (string) $validated['start_time'],
            'end_time' => (string) $validated['end_time'],
            'available_from' => $this->dateOrNull('available_from')?->format('Y-m-d'),
            'available_until' => $this->dateOrNull('available_until')?->format('Y-m-d'),
            // Cast at the boundary: a browser sends "8", and an int column
            // that silently receives a string is how arithmetic on it
            // concatenates instead of adding.
            'capacity' => (int) $validated['capacity'],
        ];
    }

    private function dateOrNull(string $field): ?CarbonImmutable
    {
        $value = trim((string) $this->input($field));

        if ($value === '') {
            return null;
        }

        try {
            return Dates::parseDate($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
