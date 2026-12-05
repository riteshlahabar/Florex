<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Florex\Delivery\Repositories\Admin\BlackoutDateAdminRepository;

/**
 * Days FLOREX does not deliver. Opens on the upcoming ones.
 */
class BlackoutDatesTable extends DataTable
{
    public const HEADINGS = ['Date', 'Reason'];

    protected function columns(): array
    {
        return [
            Column::make('date', 'Date')->sortable(),
            Column::make('reason', 'Reason'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(BlackoutDateAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.delivery.rows.blackout';
    }

    protected function defaultFilters(): array
    {
        return ['when' => 'upcoming'];
    }

    protected function filterOptions(): array
    {
        return ['when' => ['label' => 'Show', 'options' => ['upcoming' => 'Upcoming', 'past' => 'Past']]];
    }

    protected function emptyMessage(): string
    {
        return 'No blackout dates. Add one for a festival or holiday when FLOREX will not deliver.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by reason';
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }

    protected function exportRow(mixed $row): array
    {
        /** @var DeliveryBlackoutDate $row */
        return [Dates::date($row->date), $row->reason];
    }
}
