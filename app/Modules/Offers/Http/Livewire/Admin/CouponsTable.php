<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use App\Support\Money;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Offers\Enums\CouponScope;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;

/**
 * The coupons list. "Used" is the redemption count - the number that tells
 * staff whether a usage limit is about to bite.
 */
class CouponsTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('code', 'Code')->sortable(),
            Column::make('discount', 'Discount'),
            Column::make('min_order', 'Min order (INR)')->sortable('min_order_paise')->numeric(),
            Column::make('redemptions_count', 'Used')->sortable()->numeric(),
            Column::make('window', 'Valid'),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(CouponAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.offers.rows.coupon';
    }

    protected function filterOptions(): array
    {
        return [
            'type' => ['label' => 'Type', 'options' => ['percent' => 'Percent off', 'fixed' => 'Amount off']],
            'status' => ['label' => 'Status', 'options' => [
                'active' => 'Active', 'draft' => 'Draft', 'inactive' => 'Inactive', 'expired' => 'Expired',
            ]],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No coupons yet. A coupon is a code customers type at checkout for a percentage '
            .'or a fixed amount off.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by code or description';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Coupon $row */
        return [
            $row->code,
            $row->description,
            $row->type === CouponType::Percent ? 'Percent' : 'Fixed',
            $row->type === CouponType::Percent ? (string) $row->value : Money::fromPaise($row->value)->rupees(),
            $row->min_order_paise?->rupees(),
            $row->usage_limit,
            $row->per_user_limit,
            $row->redemptions_count,
            Dates::dateTime($row->starts_at),
            Dates::dateTime($row->ends_at),
            match (true) {
                $row->is_draft => 'Draft',
                $row->is_active => 'Active',
                default => 'Inactive',
            },
            $row->applies_to->value,
            $row->applies_to === CouponScope::Manual
                ? implode(', ', app(ProductAdminRepository::class)->skusFor(array_map('intval', $row->scope_config['product_ids'] ?? [])))
                : null,
            $row->applies_to === CouponScope::Category
                ? implode(', ', CategorySelection::fromConfig($row->scope_config ?? []))
                : null,
            $row->customer_type?->label(),
            $row->combines_with_offers ? 'Yes' : 'No',
        ];
    }

    protected function exportHeadings(): array
    {
        return CouponHeadings::ALL;
    }
}
