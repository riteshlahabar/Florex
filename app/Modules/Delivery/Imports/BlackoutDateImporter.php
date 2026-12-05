<?php

declare(strict_types=1);

namespace Florex\Delivery\Imports;

use App\Support\Admin\Import\RowImporter;
use App\Support\Dates;
use App\Support\Rules\IstDate;
use Florex\Delivery\Actions\SaveBlackoutDateAction;
use Florex\Delivery\Http\Livewire\Admin\BlackoutDatesTable;

/**
 * Blackout dates from a sheet - a year's holidays in one go. Matched on the
 * date, so re-importing a row only updates its reason.
 */
final class BlackoutDateImporter implements RowImporter
{
    public function __construct(private readonly SaveBlackoutDateAction $save) {}

    public function headings(): array
    {
        return BlackoutDatesTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'string', new IstDate, 'distinct'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Every row needs a date (dd-mm-yyyy).',
            'date.distinct' => 'This date appears twice in the file.',
            'reason.max' => 'Keep the reason under 255 characters.',
        ];
    }

    public function save(array $row): void
    {
        $reason = trim((string) ($row['reason'] ?? ''));

        $this->save->handle(Dates::parseDate((string) $row['date']), $reason === '' ? null : $reason);
    }
}
