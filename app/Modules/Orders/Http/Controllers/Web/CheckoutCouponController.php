<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Web;

use App\Support\Analytics\AnalyticsEvent;
use Florex\Cart\Actions\ApplyCouponAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Actions\RemoveCouponAction;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Orders\Http\Requests\Web\CheckoutCouponRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The coupon box on the website's checkout. The coupon is stored on the cart
 * by the same Actions the app uses, and is checked again when the order is
 * placed. Both buttons post the whole checkout form, so withInput() brings the
 * address, date, slot, payment method and note back as they were.
 */
class CheckoutCouponController
{
    use ResolvesCurrentCart;

    public function store(CheckoutCouponRequest $request, GetCartAction $getCart, ApplyCouponAction $applyCoupon): RedirectResponse
    {
        try {
            $applied = $applyCoupon->handle($this->currentCart($request, $getCart), $request->code());
        } catch (CouponInvalidException $refused) {
            return redirect()->route('checkout')
                ->withErrors(['coupon_code' => $refused->getMessage()])
                ->withInput();
        }

        (new AnalyticsEvent('apply_coupon', ['coupon' => $applied->coupon->code]))->flash();

        return $this->back($request, "Coupon {$applied->coupon->code} applied.");
    }

    public function destroy(Request $request, GetCartAction $getCart, RemoveCouponAction $removeCoupon): RedirectResponse
    {
        $removeCoupon->handle($this->currentCart($request, $getCart));

        return $this->back($request, 'Coupon removed.');
    }

    private function back(Request $request, string $status): RedirectResponse
    {
        return redirect()->route('checkout')
            ->withFragment('coupon')
            ->with('status', $status)
            ->withInput($request->except(['coupon_code', '_token']));
    }
}
