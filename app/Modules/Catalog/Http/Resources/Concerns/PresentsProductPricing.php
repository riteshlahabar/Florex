<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources\Concerns;

use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Data\DisplayPrice;
use Florex\Catalog\Models\Product;
use Florex\Customers\Support\PriceAccess;

/**
 * Pricing for a Resource, computed nowhere near a Resource.
 *
 * This used to hold the rules itself - which variant a card quotes, and the
 * discount percentage - and the storefront held its own copy. The two agreed by
 * coincidence until they didn't: the web rounded the percentage where this
 * floored it, and the variant choice differed on any product whose cheapest
 * variant was not the first one loaded.
 *
 * So there is one implementation now, `GetDisplayPriceAction`, and this trait
 * only fetches from it. Do not add a calculation here: a percentage computed in
 * a Resource is a second source of truth for a number a customer compares
 * against the website.
 */
trait PresentsProductPricing
{
    /**
     * The price a card or a product page shows, or null when the product has no
     * active variant - render it unavailable, never free.
     *
     * The Action reads already-loaded variants when the caller eager-loaded
     * them, so a grid of cards issues no query per card.
     */
    protected function displayPrice(Product $product): ?DisplayPrice
    {
        return app(GetDisplayPriceAction::class)->handle($product);
    }

    /**
     * False for anyone but an approved customer. Every price, MRP and discount
     * field in a Resource must ask this first and send null (or 0) instead.
     */
    protected function pricesVisible(): bool
    {
        return app(PriceAccess::class)->visible();
    }

    /**
     * An image path becomes an absolute URL: the Flutter client cannot resolve
     * a relative one.
     */
    protected function imageUrl(?string $path): ?string
    {
        return $path === null || $path === '' ? null : asset($path);
    }
}
