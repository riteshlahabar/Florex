<?php

declare(strict_types=1);

namespace Florex\Offers\Data;

use App\Support\Money;
use Florex\Offers\Models\Coupon;

/**
 * A coupon that passed every check, together with the discount it grants for
 * this particular cart, and the part of the cart that discount is taken off.
 */
final readonly class CouponEvaluation
{
    /**
     * @param  array<int, int|string>|null  $coveredKeys  the covered lines' keys; null when it covers everything
     */
    public function __construct(
        public Coupon $coupon,
        public Money $discount,
        public Money $coveredSubtotal,
        private ?array $coveredKeys = null,
    ) {}

    /** Whether the line with this key shares the discount - its tax follows. */
    public function covers(int|string $key): bool
    {
        return $this->coveredKeys === null || in_array($key, $this->coveredKeys, true);
    }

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
