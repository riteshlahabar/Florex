<?php

declare(strict_types=1);

namespace Florex\Catalog\View\Components;

use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\StockLevels;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-product.low-stock :item="$product" class="..." />` - "Low stock" on a
 * product or variant, and nothing at all when it has plenty or none. Never says
 * how many are left.
 */
class LowStock extends Component
{
    public StockLevel $level;

    public function __construct(StockLevels $levels, Product|ProductVariant $item)
    {
        $this->level = $item instanceof Product ? $levels->ofProduct($item) : $levels->of($item);
    }

    public function shouldRender(): bool
    {
        return $this->level === StockLevel::LowStock;
    }

    public function render(): View
    {
        return view('components.product.low-stock');
    }
}
