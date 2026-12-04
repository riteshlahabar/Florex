<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Cart\Actions\ApplyCouponAction;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\RemoveCouponAction;
use Florex\Cart\Http\Requests\ApplyCouponRequest;
use Florex\Cart\Http\Requests\CartRequest;
use Florex\Cart\Http\Resources\CartResource;
use Florex\Cart\Http\Support\CartResolver;
use Florex\Cart\Models\Cart;
use Illuminate\Http\JsonResponse;

/**
 * The coupon on a cart.
 *
 * Validity is Offers' decision, not this controller's and not a Resource's: an
 * invalid code raises COUPON_INVALID with a message specific enough for the
 * client to show against the field - not started, expired, minimum not met,
 * usage limit reached, already used by this customer.
 *
 * Throttled, because a coupon field with no limit is a way to enumerate live
 * codes.
 */
final class CartCouponController extends Controller
{
    public function __construct(private readonly CartResolver $resolver) {}

    /**
     * POST /cart/coupon
     */
    public function store(
        ApplyCouponRequest $request,
        ApplyCouponAction $applyCoupon,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        $resolved = $this->resolver->resolve($request);

        $applyCoupon->handle($resolved->cart, $request->code());

        return ApiResponse::data($this->cart($resolved->cart, $request->pincode(), $totals));
    }

    /**
     * DELETE /cart/coupon
     *
     * Idempotent: removing a coupon from a cart that has none is a success, so
     * a client clearing state need not check first.
     */
    public function destroy(
        CartRequest $request,
        RemoveCouponAction $removeCoupon,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        $resolved = $this->resolver->resolve($request);

        $removeCoupon->handle($resolved->cart);

        return ApiResponse::data($this->cart($resolved->cart, $request->pincode(), $totals));
    }

    private function cart(Cart $cart, ?string $pincode, CalculateCartTotalsAction $totals): CartResource
    {
        $loaded = $this->resolver->loadForResponse($cart);

        return new CartResource([
            'cart' => $loaded,
            'totals' => $totals->handle($loaded, $pincode),
        ]);
    }
}
