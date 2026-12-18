<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\Admin\PincodeAdminRepository;

/**
 * Serviceable PIN codes - business rule 2's whole footprint. Each row has the
 * standard Active / Inactive toggle, edit icon and guarded delete icon.
 */
class PincodesTable extends DataTable
{
    public const HEADINGS = ['PIN code', 'Area', 'Delivery charge (INR)', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('pincode', 'PIN')->sortable()->width('15%'),
            Column::make('area_name', 'Area')->sortable()->width('31%'),
            Column::make('charge', 'Delivery charge (INR)')->sortable('delivery_charge_paise')->numeric()->width('20%'),
            Column::make('status', 'Status')->centered()->width('17%'),
            Column::actions()->width('17%'),
        ];
    }

    protected function source(): TableSource
    {
        return app(PincodeAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.delivery.rows.pincode';
    }

    protected function filterOptions(): array
    {
        return [
            'status' => ['label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No PIN codes yet. Until one is added, nobody can check out.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by PIN or area';
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }

    protected function exportRow(mixed $row): array
    {
        /** @var ServicePincode $row */
        return [
            $row->pincode,
            $row->area_name,
            $row->delivery_charge_paise?->rupees(),
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }
}
