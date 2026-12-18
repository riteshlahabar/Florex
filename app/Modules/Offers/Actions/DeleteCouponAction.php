<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a coupon - only when it has never been used.
 *
 * A redemption is the record of the discount a past order was given, and the
 * order itself names its coupon. Deleting a used coupon would cascade away
 * the redemptions and blank the orders' coupon, so any use blocks the delete
 * and the admin is offered switching it off instead. Carts holding the code
 * simply lose it (the cart's coupon is nulled on delete).
 */
class DeleteCouponAction
{
    public function __construct(private readonly CouponAdminRepository $coupons) {}

    /**
     * @throws ValidationException
     */
    public function handle(Coupon $coupon): void
    {
        $blockers = $this->coupons->deletionBlockers($coupon);

        if ($blockers !== []) {
            throw ValidationException::withMessages([
                'coupon' => "{$coupon->code} cannot be deleted: it has ".implode(' and ', $blockers)
                    .'. Switch it off instead - customers can no longer use it and order history stays intact.',
            ]);
        }

        $this->coupons->delete($coupon);
    }
}
