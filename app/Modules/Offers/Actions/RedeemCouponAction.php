<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Money;
use Florex\Offers\Repositories\CouponRedemptionRepository;

/**
 * Called inside the order transaction. The unique order_id on the redemptions
 * table is what makes a retried placement safe.
 */
class RedeemCouponAction
{
    public function __construct(private readonly CouponRedemptionRepository $redemptions) {}

    public function handle(int $couponId, int $userId, int $orderId, Money $discount): void
    {
        $this->redemptions->create($couponId, $userId, $orderId, $discount);
    }
}
