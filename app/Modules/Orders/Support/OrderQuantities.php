<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Data\PricedLine;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;

/**
 * What an order holds or sold, per variant, and what that stock currently is.
 */
final class OrderQuantities
{
    /**
     * Summed per variant: the same variant can appear on two lines.
     *
     * @return array<int, int> variant id => quantity
     */
    public static function for(Order $order): array
    {
        $quantities = [];

        foreach ($order->loadMissing('items')->items as $item) {
            $variantId = (int) $item->product_variant_id;

            if ($variantId !== 0) {
                $quantities[$variantId] = ($quantities[$variantId] ?? 0) + (int) $item->quantity;
            }
        }

        return $quantities;
    }

    /**
     * The same for an order whose items are not saved yet.
     *
     * @param  array<int, PricedLine>  $lines
     * @return array<int, int> variant id => quantity
     */
    public static function ofLines(array $lines): array
    {
        $quantities = [];

        foreach ($lines as $line) {
            $quantities[$line->variantId] = ($quantities[$line->variantId] ?? 0) + $line->quantity;
        }

        return $quantities;
    }

    /**
     * Placed but not confirmed: the order's stock is reserved, not deducted.
     */
    public static function isHolding(OrderStatus $status): bool
    {
        return $status === OrderStatus::AwaitingConfirmation;
    }
}
