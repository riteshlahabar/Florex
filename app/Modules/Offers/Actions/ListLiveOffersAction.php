<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\OfferRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The offers live now, without their products. For the sitemap; the Offers page
 * uses ListOffersAction, which also finds the products of each.
 */
class ListLiveOffersAction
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
