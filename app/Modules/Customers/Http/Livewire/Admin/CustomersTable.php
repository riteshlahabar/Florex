<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;

/**
 * The customers list. Export only - see CustomerController for why there is
 * no import.
 */
class CustomersTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('name', 'Name')->sortable(),
            Column::make('email', 'Email')->sortable(),
            Column::make('phone', 'Phone')->sortable(),
            Column::make('orders_count', 'Orders')->sortable()->numeric(),
            Column::make('orders_max_placed_at', 'Last order')->sortable(),
            Column::make('created_at', 'Joined')->sortable(),
            Column::make('approval_status', 'Approval')->sortable(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(CustomerAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.customers.rows.customer';
    }

    protected function filterOptions(): array
    {
        return [
            'approval' => ['label' => 'Approval', 'options' => ApprovalStatus::options()],
            'status' => ['label' => 'Status', 'options' => ['active' => 'Active', 'inactive' => 'Disabled']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No customers yet. An account is created the first time someone signs in with their mobile number.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by name, business, email or phone';
    }

    protected function exportHeadings(): array
    {
        return ['Name', 'Email', 'Phone', 'Orders', 'Last order', 'Joined', 'Last sign-in', 'Type', 'Business name', 'GSTIN', 'Approval', 'Status'];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var User $row */
        return [
            $row->name,
            $row->email,
            $row->phone,
            $row->orders_count,
            Dates::dateTime($row->orders_max_placed_at),
            Dates::dateTime($row->created_at),
            Dates::dateTime($row->last_login_at),
            $row->customer_type?->label(),
            $row->business_name,
            $row->gstin,
            $row->isDeleted() ? '' : $row->approval_status->label(),
            $row->isDeleted() ? 'Deleted' : ($row->is_active ? 'Active' : 'Disabled'),
        ];
    }
}
