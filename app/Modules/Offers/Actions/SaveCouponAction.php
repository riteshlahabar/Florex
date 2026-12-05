<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;

/**
 * Adds or edits a coupon.
 *
 * The code is stored upper-case because `CouponRepository::findActiveByCode()`
 * upper-cases what the customer types; a code saved as "diwali10" would never
 * match anything.
 */
class SaveCouponAction
{
    public function __construct(private readonly CouponAdminRepository $coupons) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?Coupon $coupon, array $attributes): Coupon
    {
        if (array_key_exists('code', $attributes)) {
            $attributes['code'] = mb_strtoupper(trim((string) $attributes['code']));
        }

        return $this->coupons->save($coupon, $attributes);
    }
}
