<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use App\Support\Casts\MoneyCast;
use Florex\Catalog\Database\Factories\ProductVariantFactory;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Support\QuantityRule;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The variant carries the price. mrp_paise is the strike-through price, and the
 * discount percentage is derived from the pair rather than stored.
 *
 * `stock` is an indicative count, not a gate: rule 5 puts a human between a
 * paid order and a confirmed sale, so nothing refuses an order because this
 * number is low. See the column's migration.
 */
#[Fillable([
    'product_id', 'name', 'unit', 'min_quantity', 'quantity_step', 'stems_per_pack',
    'sku', 'price_paise', 'mrp_paise', 'stock',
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
            // What one unit is: the price and the stock both count one of these.
            'unit' => VariantUnit::class,
            // How many may be bought: read through Support\QuantityRule.
            'min_quantity' => 'integer',
            'quantity_step' => 'integer',
            'stems_per_pack' => 'integer',
            'price_paise' => MoneyCast::class,
            'mrp_paise' => MoneyCast::class,
            'stock' => 'integer',
            'reserved_stock' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Units no other order is holding: stock minus reserved_stock, never below
     * zero. The one PHP definition; `FiltersSellable::whereHasVariantInStock`
     * is its SQL twin and must stay in step with it.
     */
    public function availableStock(): int
    {
        return max(0, (int) $this->stock - (int) $this->reserved_stock);
    }

    /** Enough free for the smallest quantity it sells in. */
    public function isInStock(): bool
    {
        return $this->availableStock() >= QuantityRule::of($this)->min;
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Up to five photos, first first. Eager-load it (`variants.images`) on any
     * page or endpoint that lists variants.
     *
     * @return HasMany<ProductVariantImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductVariantImage::class)->orderBy('sort_order')->orderBy('id');
    }
}
