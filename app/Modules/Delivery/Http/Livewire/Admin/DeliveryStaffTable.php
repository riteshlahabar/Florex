<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Delivery\Models\DeliveryStaff;
use Florex\Delivery\Repositories\Admin\DeliveryStaffAdminRepository;

/**
 * Delivery staff: who they are, how to reach them and whether they can be given
 * orders. Edit, guarded delete and the Active / Inactive switch on each row.
 */
class DeliveryStaffTable extends DataTable
{
    public const HEADINGS = ['Employee ID', 'Name', 'Mobile', 'Vehicle details', 'Assigned area', 'Available', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('name', 'Name')->sortable(),
            Column::make('employee_code', 'Employee ID')->sortable(),
            Column::make('phone', 'Mobile')->sortable(),
            Column::make('vehicle_details', 'Vehicle')->sortable(),
            Column::make('assigned_area', 'Assigned area')->sortable(),
            Column::make('is_available', 'Available')->sortable(),
            Column::make('status', 'Status')->sortable('is_active'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(DeliveryStaffAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.delivery.rows.staff';
    }

    protected function filterOptions(): array
    {
        return [
            'status' => ['label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
            'available' => ['label' => 'Available', 'options' => ['yes' => 'Yes', 'no' => 'No']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No delivery staff yet. Add the people who deliver orders, then assign orders to them on Deliveries.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Name, employee ID, mobile or area';
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }

    protected function exportRow(mixed $row): array
    {
        /** @var DeliveryStaff $row */
        return [
            $row->employee_code,
            $row->name,
            $row->phone,
            $row->vehicle_details,
            $row->assigned_area,
            $row->is_available ? 'Yes' : 'No',
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }
}
