<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\OfferRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The live offers for the storefront Offers page and the API.
 *
 * An offer is a curated grouping for display - it grants no discount by itself,
 * which coupons do. Resolving an offer's `selection_config` into products is
 * GetOfferAction's job, not this listing's.
 */
class ListOffersAction
{
    public function __construct(private readonly OfferRepository $offers) {}

    /**
     * @return Collection<int, Offer>
     */
    public function handle(): Collection
    {
        return $this->offers->live();
    }
}
