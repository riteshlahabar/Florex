<?php

declare(strict_types=1);

namespace Florex\Delivery\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Delivery\Actions\SaveSlotAction;
use Florex\Delivery\Http\Livewire\Admin\SlotsTable;
use Florex\Delivery\Repositories\Admin\SlotAdminRepository;
use Illuminate\Support\Str;

/**
 * Delivery slots from a sheet, matched on the label customers read.
 * Times are HH:MM in 24-hour form.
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
            'label' => ['required', 'string', 'min:2', 'max:60', 'distinct'],
            'starts' => ['required', self::TIME],
            'ends' => ['required', self::TIME, 'after:starts'],
            'capacity' => ['required', 'integer', 'min:0', 'max:1000'],
            'order' => ['nullable', 'integer', 'min:0', 'max:255'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => 'Every row needs a label - customers read it at checkout.',
            'label.distinct' => 'This label appears twice in the file.',
            'starts.required' => 'Every row needs a start time.',
            'starts.regex' => 'Write the start time as HH:MM, e.g. 09:00.',
            'ends.regex' => 'Write the end time as HH:MM, e.g. 12:00.',
            'ends.after' => 'The slot must end after it starts.',
            'capacity.required' => 'Every row needs a capacity. Use 0 to stop new bookings.',
            'capacity.integer' => 'Capacity is a whole number.',
        ];
    }

    public function save(array $row): void
    {
        $label = trim((string) $row['label']);

        $attributes = [
            'label' => $label,
            'start_time' => Str::substr((string) $row['starts'], 0, 5),
            'end_time' => Str::substr((string) $row['ends'], 0, 5),
            'capacity' => (int) $row['capacity'],
        ];

        if (($row['order'] ?? null) !== null) {
            $attributes['sort_order'] = (int) $row['order'];
        }

        if (($row['status'] ?? null) !== null) {
            $attributes['is_active'] = Flag::parse($row['status']);
        }

        $this->save->handle($this->slots->findByLabel($label), $attributes);
    }
}
