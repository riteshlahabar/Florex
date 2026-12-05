<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\Admin\SlotAdminRepository;
use Illuminate\Support\Str;

/**
 * Delivery slots - business rule 4. Capacity is edited in place on each row.
 */
class SlotsTable extends DataTable
{
    public const HEADINGS = ['Label', 'Starts', 'Ends', 'Capacity', 'Order', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('label', 'Label')->sortable(),
            Column::make('start_time', 'Window')->sortable(),
            Column::make('capacity', 'Capacity')->sortable()->numeric(),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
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
            'status' => ['label' => 'Status', 'options' => ['active' => 'Open', 'inactive' => 'Closed']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No slots yet. Until one is open, no delivery date can be offered and nobody can check out.';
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
            Str::substr((string) $row->start_time, 0, 5),
            Str::substr((string) $row->end_time, 0, 5),
            $row->capacity,
            $row->sort_order,
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }
}
