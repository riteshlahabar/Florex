<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Controllers\Web;

use Florex\Offers\Actions\GetBannerCouponAction;
use Florex\Offers\Actions\GetOfferAction;
use Florex\Offers\Actions\ListOffersAction;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Offers and curated collections.
 *
 * Which products an offer contains is resolved by the Action across all four
 * selection modes, so the storefront and the app show the same collection.
 * Offers carry a live starts_at/ends_at window and are deliberately not
 * cached: an expired offer must stop appearing the moment it expires.
 */
class OfferController
{
    public function index(ListOffersAction $listOffers, GetBannerCouponAction $bannerCoupon): View
    {
        return view('storefront.offers.index', [
            'offers' => $listOffers->handle(),
            'bannerCoupon' => $bannerCoupon->handle(),
        ]);
    }

    public function show(string $slug, GetOfferAction $getOffer): View
    {
        $offer = $getOffer->handle($slug);

        // Missing, inactive or outside its window are all simply not found.
        if ($offer === null) {
            throw new NotFoundHttpException;
        }

        return view('storefront.offers.show', [
            'collection' => $offer,
        ]);
    }
}
