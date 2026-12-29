<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Repositories\CouponRepository;

/**
 * Makes orders with the same limited coupon wait for each other, so two
 * customers can never both take its last use.
 *
 * Call it as the first query of the order transaction: the usage counts read
 * afterwards then include every order that was committed while this one waited.
 */
class HoldCouponAction
{
    public function __construct(private readonly CouponRepository $coupons) {}

    public function handle(?string $code): void
    {
        if ($code !== null && trim($code) !== '') {
            $this->coupons->lockLimited($code);
        }
    }
}
