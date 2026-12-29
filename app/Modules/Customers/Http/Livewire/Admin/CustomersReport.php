<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\ReportTable;
use App\Support\Dates;
use App\Support\Money;
use Florex\Admin\Enums\AdminAbility;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Enums\CustomerType;
use Florex\Customers\Repositories\Admin\CustomersReportRepository;
use Florex\Orders\Support\SaleRule;

/**
 * Who bought, how often and who came back; or who registered, and whether they
 * are approved. What a customer spent is for the roles that see sales.
 */
class CustomersReport extends ReportTable
{
    private const array BY = [
        CustomersReportRepository::BY_PURCHASE => 'Customers who bought',
        CustomersReportRepository::BY_REGISTRATION => 'New customers',
    ];

    protected function ability(): AdminAbility
    {
        return AdminAbility::ViewCustomers;
    }

    protected function basis(): string
    {
        $test = $this->chosen('kind', SaleRule::kinds()) === SaleRule::TEST;

        return $this->registrations()
            ? 'By registration date. Orders are '.($test ? 'test orders' : 'sales').' of all time.'
            : 'By order date. '.($test
                ? 'Test orders only: no money was taken for these.'
                : 'Sales only: unpaid, cancelled, refunded and test orders are left out.')
                .' A repeat customer has bought more than once, earlier orders included.';
    }

    protected function columns(): array
    {
        $customer = [
            Column::make('name', 'Customer')->sortable(),
            Column::make('business_name', 'Business')->sortable(),
            Column::make('phone', 'Phone')->sortable(),
            Column::make('customer_type', 'Type')->sortable(),
        ];

        return $this->registrations() ? [
            ...$customer,
            Column::make('registered_at', 'Registered')->sortable(),
            Column::make('approval_status', 'Approval')->sortable(),
            Column::make('account', 'Account'),
            Column::make('sales_ever', 'Orders')->sortable()->numeric(),
        ] : [
            ...$customer,
            Column::make('sales_count', 'Orders')->sortable()->numeric(),
            ...($this->maySeeMoney() ? [Column::make('sales_sum', 'Spent')->sortable()->numeric()] : []),
            Column::make('sales_ever', 'Orders so far')->sortable()->numeric(),
            Column::make('is_repeat', 'Repeat customer')->sortable(),
            Column::make('last_sale_at', 'Last order')->sortable(),
        ];
    }

    protected function moneyColumns(): array
    {
        return ['sales_sum'];
    }

    protected function source(): CustomersReportRepository
    {
        return app(CustomersReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'by' => ['label' => 'Show', 'required' => true, 'options' => self::BY],
            'kind' => ['label' => 'Orders', 'required' => true, 'options' => SaleRule::kinds()],
        ];
    }

    protected function searchPlaceholder(): string
    {
        return 'Name, business or phone';
    }

    protected function totals(): array
    {
        if ($this->registrations()) {
            $sum = $this->source()->totals($this->tableQuery(), ['is_approved', 'is_pending']);

            return ['Registered' => $sum['lines'], 'Approved' => $sum['is_approved'], 'Pending approval' => $sum['is_pending']];
        }

        $sum = $this->source()->totals($this->tableQuery(), ['is_repeat', 'sales_count', 'sales_sum']);

        return [
            'Customers' => $sum['lines'],
            'Repeat customers' => $sum['is_repeat'],
            'Orders' => $sum['sales_count'],
            ...($this->maySeeMoney() ? ['Spent' => Money::fromPaise($sum['sales_sum'])] : []),
        ];
    }

    protected function cells(object $row): array
    {
        $customer = [
            'name' => $row->name ?: 'No name yet',
            'business_name' => $row->business_name,
            'phone' => $row->phone,
            'customer_type' => CustomerType::tryFrom((string) $row->customer_type)?->label(),
        ];

        if ($this->registrations()) {
            $deleted = $row->deleted_at !== null;

            return [
                ...$customer,
                'registered_at' => Dates::date($row->registered_at),
                'approval_status' => $deleted ? null : ApprovalStatus::tryFrom((string) $row->approval_status)?->label(),
                'account' => $deleted ? 'Deleted' : ($row->is_active ? 'Active' : 'Disabled'),
                'sales_ever' => (int) $row->sales_ever,
            ];
        }

        return [
            ...$customer,
            'sales_count' => (int) $row->sales_count,
            ...($this->maySeeMoney() ? ['sales_sum' => Money::fromPaise((int) $row->sales_sum)] : []),
            'sales_ever' => (int) $row->sales_ever,
            'is_repeat' => (int) $row->is_repeat === 1 ? 'Yes' : 'No',
            'last_sale_at' => Dates::date($row->last_sale_at),
        ];
    }

    protected function links(object $row): array
    {
        return ['name' => route('admin.customers.show', (int) $row->row_key)];
    }

    private function registrations(): bool
    {
        return $this->chosen('by', self::BY) === CustomersReportRepository::BY_REGISTRATION;
    }
}
