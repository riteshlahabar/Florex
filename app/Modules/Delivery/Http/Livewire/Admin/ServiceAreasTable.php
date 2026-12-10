<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Delivery\Models\ServiceArea;
use Florex\Delivery\Repositories\Admin\ServiceAreaAdminRepository;

/**
 * The service areas list: type, place, charge, status. Exported and imported
 * with HEADINGS, matched on type, state and city.
 */
class ServiceAreasTable extends DataTable
{
    public const HEADINGS = ['Type', 'State', 'City', 'Delivery charge (INR)', 'Status'];

    /**
     * @return array<int, Column>
     */
    protected function columns(): array
    {
        return [
            Column::make('type', 'Type')->sortable(),
            Column::make('state', 'Area and charge')->sortable(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(ServiceAreaAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.delivery.rows.area';
    }

    /**
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    protected function filterOptions(): array
    {
        return [
            'status' => ['label' => 'Status', 'options' => ['active' => 'Delivering', 'inactive' => 'Not delivering']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No areas yet. Only the PIN codes on the PIN code screen are delivered to.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by state or city';
    }

    /**
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }

    /**
     * @return array<int, string|float|int|null>
     */
    protected function exportRow(mixed $row): array
    {
        /** @var ServiceArea $row */
        return [
            $row->type->label(),
            $row->state,
            $row->district,
            $row->delivery_charge_paise?->rupees(),
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }
}
