<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

/**
 * The booking rules of the products being delivered together. Catalog builds it
 * from a product, a cart's lines or an order's lines; BookingRules applies it,
 * so every item must suit the date.
 */
final readonly class DeliveryLimits
{
    /** @var array<int, ProductDeliveryLimit> only the products that limit something */
    public array $products;

    /**
     * @param  array<int, ProductDeliveryLimit>  $products
     */
    public function __construct(array $products = [])
    {
        $this->products = array_values(array_filter(
            $products,
            fn (ProductDeliveryLimit $product): bool => $product->limitsAnything(),
        ));
    }

    /** Nothing chosen yet: only the shop's own rules apply. */
    public static function none(): self
    {
        return new self;
    }

    public function isEmpty(): bool
    {
        return $this->products === [];
    }
}
