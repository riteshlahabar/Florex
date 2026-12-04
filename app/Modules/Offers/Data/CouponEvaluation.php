<?php

declare(strict_types=1);

namespace Florex\Offers\Data;

use App\Support\Money;
use Florex\Offers\Models\Coupon;

/**
 * A coupon that passed every check, together with the discount it grants for
 * this particular subtotal.
 */
final readonly class CouponEvaluation
{
    public function __construct(
        public Coupon $coupon,
        public Money $discount,
    ) {}

    /**
     * @return array{code: string, description: string|null, discount: array{paise: int, display: string}}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->coupon->code,
            'description' => $this->coupon->description,
            'discount' => $this->discount->toArray(),
        ];
    }
}
