<?php

declare(strict_types=1);

namespace Florex\Delivery\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Dates;
use App\Support\Rules\IstDate;
use Florex\Delivery\Actions\SaveSlotAction;
use Florex\Delivery\Http\Livewire\Admin\SlotsTable;
use Florex\Delivery\Repositories\Admin\SlotAdminRepository;
use Florex\Delivery\Rules\OnOrAfterDate;
use Illuminate\Support\Str;

/**
 * Delivery slots from a sheet, matched on their times and date range. Times
 * are HH:MM in 24-hour form; dates dd-mm-yyyy, both optional (empty = every
 * day). The Label column is ignored: it is always made from the times.
 */
final class SlotImporter implements RowImporter
{
    private const TIME = 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';

    public function __construct(
        private readonly SaveSlotAction $save,
        private readonly SlotAdminRepository $slots,
    ) {}

    public function headings(): array
    {
        return SlotsTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'available_from' => ['nullable', 'string', new IstDate],
            'available_until' => ['nullable', 'string', new IstDate,
                new OnOrAfterDate('available_from', 'Available until must be on or after Available from.')],
            'starts' => ['required', self::TIME],
            'ends' => ['required', self::TIME, 'after:starts'],
            'capacity' => ['required', 'integer', 'min:0', 'max:1000'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'starts.required' => 'Every row needs a start time.',
            'starts.regex' => 'Write the start time as HH:MM, e.g. 09:00.',
            'ends.required' => 'Every row needs an end time.',
            'ends.regex' => 'Write the end time as HH:MM, e.g. 12:00.',
            'ends.after' => 'The slot must end after it starts.',
            'capacity.required' => 'Every row needs a capacity. Use 0 to stop new bookings.',
            'capacity.integer' => 'Capacity is a whole number.',
        ];
    }

    public function save(array $row): void
    {
        $start = Str::substr((string) $row['starts'], 0, 5);
        $end = Str::substr((string) $row['ends'], 0, 5);
        $from = $this->isoDate($row['available_from'] ?? null);
        $until = $this->isoDate($row['available_until'] ?? null);

        $attributes = [
            'start_time' => $start,
            'end_time' => $end,
            'available_from' => $from,
            'available_until' => $until,
            'capacity' => (int) $row['capacity'],
        ];

        if (($row['status'] ?? null) !== null) {
            $attributes['is_active'] = Flag::parse($row['status']);
        }

        $this->save->handle($this->slots->findMatching($start.':00', $end.':00', $from, $until), $attributes);
    }

    private function isoDate(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Dates::parseDate($value)->format('Y-m-d');
    }
}
