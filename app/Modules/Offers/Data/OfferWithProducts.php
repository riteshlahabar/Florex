<?php

declare(strict_types=1);

namespace Florex\Offers\Data;

use Florex\Offers\Models\Offer;
use Illuminate\Support\Collection;

/**
 * An offer and the products it contains, resolved once so the storefront page
 * and the API show the same thing.
 */
final readonly class OfferWithProducts
{
    /**
     * @param  Collection<int, mixed>  $products
     */
    public function __construct(
        public Offer $offer,
        public Collection $products,
    ) {}

    public function isEmpty(): bool
    {
        return $this->products->isEmpty();
    }
}
