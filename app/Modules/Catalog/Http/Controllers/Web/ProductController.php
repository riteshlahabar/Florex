<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Web;

use Florex\Catalog\Actions\GetDeliveryLimitsAction;
use Florex\Catalog\Actions\GetProductDetailAction;
use Florex\Catalog\Support\ProductAnalytics;
use Florex\Customers\Support\PriceAccess;
use Florex\Delivery\Actions\AvailableDatesAction;
use Florex\Delivery\Actions\CheckServiceabilityAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Product detail: gallery, variants, PIN check, offers and reviews.
 *
 * The Action returns one object carrying the product, its related products,
 * its approved reviews and the rating breakdown, so the view renders without
 * a query of its own. A missing or inactive product is a 404 here, not an
 * exception thrown deeper down.
 */
class ProductController
{
    public function show(
        string $slug,
        Request $request,
        GetProductDetailAction $getProduct,
        CheckServiceabilityAction $checkServiceability,
        AvailableDatesAction $availableDates,
        GetDeliveryLimitsAction $deliveryLimits,
        PriceAccess $access,
        ProductAnalytics $analytics,
    ): View {
        $detail = $getProduct->handle($slug);

        if ($detail === null) {
            throw new NotFoundHttpException;
        }

        /*
         | The PIN check answers on the product page as well as at checkout -
         | business rule 2. This is the no-JavaScript path: the same Action
         | runs again at order placement, so an answer shown here is never
         | what the order is finally accepted on.
         */
        $pincode = trim((string) $request->query('pincode', ''));

        $canBuy = $access->visible();

        return view('storefront.product.show', [
            'detail' => $detail,
            'product' => $detail->product,
            'displayVariant' => $detail->displayVariant,
            // Prices and buying are for approved customers; everyone else is told why.
            'canBuy' => $canBuy,
            'customer' => $access->customer(),
            'variantPrices' => $canBuy ? $detail->variantPrices : [],
            'analyticsEvent' => $analytics->viewItem($detail->product, $detail->displayVariant),
            'serviceability' => $pincode === '' ? null : $checkServiceability->handle($pincode),
            'earliestDelivery' => $availableDates->handle($deliveryLimits->forProducts([$detail->product]))[0]['date'] ?? null,
        ]);
    }
}
