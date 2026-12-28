<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Cart\Exceptions\CartEmptyException;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Exceptions\QuantityNotAllowedException;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Florex\Catalog\Support\QuantityRule;
use Florex\Offers\Data\CouponLine;
use Florex\Orders\Data\PricedLine;

/**
 * Re-prices every line from the live variant price and captures the product
 * details for the order snapshot.
 *
 * The cart snapshot is deliberately not trusted: between adding an item and
 * pressing pay, a price can change or a product can be deactivated.
 */
class RepriceCartAction
{
    public function __construct(private readonly ProductVariantRepository $variants) {}

    /**
     * @return array<int, PricedLine>
     *
     * @throws CartEmptyException
     * @throws VariantUnavailableException
     * @throws QuantityNotAllowedException
     */
    public function handle(Cart $cart): array
    {
        $cart->loadMissing('items');

        if ($cart->items->isEmpty()) {
            throw CartEmptyException::make();
        }

        $variants = $this->variants->findSellableMany(
            $cart->items->pluck('product_variant_id')->all()
        );

        $lines = [];

        foreach ($cart->items as $item) {
            $variant = $variants->get($item->product_variant_id);

            if ($variant === null) {
                throw VariantUnavailableException::forVariant($item->product_variant_id);
            }

            // Also here, because the rule may have changed since it was added.
            QuantityRule::of($variant)->assert($item->quantity, $variant->product->name);

            $lines[] = new PricedLine(
                variantId: $variant->id,
                productName: $variant->product->name,
                variantName: $variant->name,
                sku: $variant->sku,
                quantity: $item->quantity,
                unitPrice: $variant->price_paise,
                taxRateBp: (int) $variant->product->tax_rate_bp,
                unit: VariantUnit::of($variant->unit),
                couponLine: CouponLine::of($variant, $item->quantity),
            );
        }

        return $lines;
    }
}
