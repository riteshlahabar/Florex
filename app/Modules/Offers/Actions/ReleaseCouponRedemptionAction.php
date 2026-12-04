<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Repositories\CouponRedemptionRepository;

/**
 * Gives the use back when an order is rejected or cancelled - a customer must
 * not be charged a coupon use for an order FLOREX refused.
 */
class ReleaseCouponRedemptionAction
{
    public function __construct(private readonly CouponRedemptionRepository $redemptions) {}

    public function handle(int $orderId): void
    {
        $this->redemptions->deleteForOrder($orderId);
    }
}
