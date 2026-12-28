<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Http\Livewire\Admin\CatalogPicker;
use Florex\Offers\Enums\CouponScope;
use Florex\Offers\Models\Coupon;

/**
 * The "Discount applies to" part of the Add / Edit coupon form - the shared
 * CatalogPicker posting `applies_to`, `category_ids[]` and `product_ids[]` for
 * CouponRequest.
 */
class CouponProductPicker extends CatalogPicker
{
    public function boot(): void
    {
        abort_unless((bool) auth('admin')->user()?->can(AdminAbility::ManageOffers), 403);
    }

    public function mount(?Coupon $coupon = null): void
    {
        $config = $coupon?->scope_config ?? [];

        $this->start(
            $coupon?->applies_to?->value ?? CouponScope::All->value,
            CategorySelection::fromConfig($config),
            (array) ($config['product_ids'] ?? []),
        );
    }

    protected function label(): string
    {
        return 'Discount applies to';
    }

    protected function fields(): array
    {
        return ['selection' => 'applies_to', 'categories' => 'category_ids', 'products' => 'product_ids'];
    }

    protected function types(): array
    {
        return CouponScope::options();
    }

    protected function manualType(): string
    {
        return CouponScope::Manual->value;
    }

    protected function categoryType(): string
    {
        return CouponScope::Category->value;
    }

    protected function help(): array
    {
        return [
            'categories_manual' => 'Optional: narrows the Products list below.',
            'categories' => 'The discount is worked out on products in these categories only.',
            'products' => 'The discount is worked out on these products only.',
            'automatic' => 'The discount is worked out on the whole order.',
        ];
    }
}
