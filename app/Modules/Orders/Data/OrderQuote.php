<?php

declare(strict_types=1);

namespace Florex\Orders\Data;

use App\Support\Money;
use Florex\Offers\Data\CouponEvaluation;

/**
 * What the order will cost and whether it can be placed at all - returned by
 * QuoteOrderAction without writing anything.
 */
final readonly class OrderQuote
{
    /**
     * @param  array<int, PricedLine>  $lines
     */
    public function __construct(
        public array $lines,
        public Money $subtotal,
        public Money $discount,
        public Money $deliveryCharge,
        public Money $tax,
        public Money $total,
        public ?CouponEvaluation $coupon = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(fn (PricedLine $line): array => [
                'product_name' => $line->productName,
                'variant_name' => $line->variantName,
                'quantity' => $line->quantity,
                'unit_price' => $line->unitPrice->toArray(),
                'line_total' => $line->lineTotal()->toArray(),
            ], $this->lines),
            'subtotal' => $this->subtotal->toArray(),
            'discount' => $this->discount->toArray(),
            'delivery_charge' => $this->deliveryCharge->toArray(),
            'tax' => $this->tax->toArray(),
            'total' => $this->total->toArray(),
            'coupon' => $this->coupon?->toArray(),
        ];
    }
}
