<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Offers\Actions\DeleteCouponAction;
use Florex\Offers\Actions\SaveCouponAction;
use Florex\Offers\Http\Requests\Admin\CouponRequest;
use Florex\Offers\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Coupons. Delete is guarded: a coupon any order has used is refused (see
 * DeleteCouponAction), because the redemption is the record of what discount
 * a past order was given. Switching a coupon off is the reversible version.
 */
final class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.offers.coupons.index');
    }

    public function create(): View
    {
        return view('admin.offers.coupons.form', ['coupon' => null]);
    }

    public function store(CouponRequest $request, SaveCouponAction $save): RedirectResponse
    {
        $coupon = $save->handle(null, $request->couponAttributes());

        return redirect()->route('admin.offers.coupons.index')->with('status', "Coupon {$coupon->code} added.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.offers.coupons.form', ['coupon' => $coupon]);
    }

    public function update(CouponRequest $request, Coupon $coupon, SaveCouponAction $save): RedirectResponse
    {
        $save->handle($coupon, $request->couponAttributes());

        return redirect()->route('admin.offers.coupons.index')->with('status', "Coupon {$coupon->code} updated.");
    }

    public function toggle(Coupon $coupon, SaveCouponAction $save): RedirectResponse
    {
        // Switching a draft on is how it is published.
        $wasUsable = $coupon->isUsable();

        $save->handle($coupon, ['is_active' => ! $wasUsable, 'is_draft' => false]);

        return back()->with('status', $wasUsable
            ? "{$coupon->code} can no longer be used."
            : "{$coupon->code} can be used again.");
    }

    public function destroy(Coupon $coupon, DeleteCouponAction $delete): RedirectResponse
    {
        $code = $coupon->code;

        $delete->handle($coupon);

        return redirect()->route('admin.offers.coupons.index')->with('status', "Coupon {$code} deleted.");
    }
}
