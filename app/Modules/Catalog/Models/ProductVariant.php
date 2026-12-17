<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use App\Support\Casts\MoneyCast;
use Florex\Catalog\Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The variant carries the price. mrp_paise is the strike-through price, and the
 * discount percentage is derived from the pair rather than stored.
 *
 * `stock` is an indicative count, not a gate: rule 5 puts a human between a
 * paid order and a confirmed sale, so nothing refuses an order because this
 * number is low. See the column's migration.
 */
#[Fillable([
    'product_id', 'name', 'sku', 'image', 'price_paise', 'mrp_paise', 'stock',
    'is_default', 'is_active', 'sort_order',
])]
#[UseFactory(ProductVariantFactory::class)]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_paise' => MoneyCast::class,
            'mrp_paise' => MoneyCast::class,
            'stock' => 'integer',
            'reserved_stock' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
