<?php

declare(strict_types=1);

namespace Florex\Cart\Data;

use App\Support\Money;

/**
 * A preview of what the order will cost - all in paise. Orders recalculates
 * authoritatively at placement; nothing here is trusted later.
 */
final readonly class CartTotals
{
    public function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $deliveryCharge,
        public Money $tax,
        public Money $total,
        public int $itemCount,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal->toArray(),
            'discount' => $this->discount->toArray(),
            'delivery_charge' => $this->deliveryCharge->toArray(),
            'tax' => $this->tax->toArray(),
            'total' => $this->total->toArray(),
            'item_count' => $this->itemCount,
        ];
    }
}
