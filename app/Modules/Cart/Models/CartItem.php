<?php

declare(strict_types=1);

namespace Florex\Cart\Models;

use App\Support\Casts\MoneyCast;
use Florex\Cart\Database\Factories\CartItemFactory;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * unit_price_paise is the price snapshotted when the item was added, so the
 * storefront can flag a change. Orders re-prices from the variant at placement.
 */
#[Fillable(['cart_id', 'product_variant_id', 'quantity', 'unit_price_paise'])]
#[UseFactory(CartItemFactory::class)]
class CartItem extends Model
{
    /** @use HasFactory<CartItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_paise' => MoneyCast::class,
        ];
    }

    /** Still for sale: the variant is on and so is its product. */
    public function isAvailable(): bool
    {
        return $this->variant !== null && $this->variant->is_active && (bool) $this->variant->product?->isOnSale();
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
