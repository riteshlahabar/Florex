<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\Admin\SlotAdminRepository;
use Illuminate\Support\Str;

/**
 * Delivery slots - business rule 4. Each row: date range, time, capacity, the
 * Active / Inactive switch, edit and delete.
 */
class SlotsTable extends DataTable
{
    /**
     * Label is exported for reading; on import it is ignored, because it is
     * always made from the times.
     */
    public const HEADINGS = ['Label', 'Available from', 'Available until', 'Starts', 'Ends', 'Capacity', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('label', 'Label')->sortable(),
            Column::make('available_from', 'Dates')->sortable(),
            Column::make('start_time', 'Time')->sortable(),
            Column::make('capacity', 'Capacity')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(SlotAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.delivery.rows.slot';
    }

    protected function filterOptions(): array
    {
        return [
            'status' => ['label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No slots yet. Until one is active, no delivery date can be offered and nobody can check out.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by label';
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }

    protected function exportRow(mixed $row): array
    {
        /** @var DeliverySlot $row */
        return [
            $row->label,
            Dates::date($row->available_from) ?? '',
            Dates::date($row->available_until) ?? '',
            Str::substr((string) $row->start_time, 0, 5),
            Str::substr((string) $row->end_time, 0, 5),
            $row->capacity,
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }
}
