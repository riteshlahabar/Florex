<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use App\Support\Casts\MoneyCast;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Product name, variant name, SKU and unit are snapshots: renaming a product must not
 * rewrite past invoices.
 */
#[Fillable([
    'order_id', 'product_variant_id', 'product_name', 'variant_name', 'sku',
    'quantity', 'unit', 'unit_price_paise', 'line_total_paise', 'tax_rate_bp', 'tax_paise',
])]
class OrderItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit' => VariantUnit::class,
            'unit_price_paise' => MoneyCast::class,
            'line_total_paise' => MoneyCast::class,
            'tax_rate_bp' => 'integer',
            'tax_paise' => MoneyCast::class,
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
