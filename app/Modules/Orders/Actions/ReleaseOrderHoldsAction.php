<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Catalog\Actions\ReleaseVariantStockAction;
use Florex\Catalog\Actions\RestockVariantAction;
use Florex\Delivery\Actions\ReleaseSlotAction;
use Florex\Offers\Actions\ReleaseCouponRedemptionAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderQuantities;

/**
 * Gives back what an order that will not be delivered was holding - its
 * delivery slot place, its coupon use and its stock. Called with the status the
 * order had *before* it was rejected, cancelled or expired:
 *
 * - still unconfirmed: the stock was only reserved, so the hold is released;
 * - confirmed, work not started: the stock was deducted, so it is put back;
 * - processing or later: the flowers are already used, so stock stays as is.
 */
class ReleaseOrderHoldsAction
{
    public function __construct(
        private readonly ReleaseSlotAction $releaseSlot,
        private readonly ReleaseCouponRedemptionAction $releaseCoupon,
        private readonly ReleaseVariantStockAction $releaseStock,
        private readonly RestockVariantAction $restock,
    ) {}

    public function handle(Order $order, OrderStatus $statusBefore): void
    {
        $this->releaseSlot->handle($order->delivery_date->toImmutable(), $order->delivery_slot_id);
        $this->releaseCoupon->handle($order->id);

        $quantities = OrderQuantities::for($order);

        if (OrderQuantities::isHolding($statusBefore)) {
            $this->releaseStock->handle($quantities, $order->order_number);
        } elseif ($statusBefore === OrderStatus::Confirmed) {
            $this->restock->handle($quantities, $order->order_number);
        }
    }
}
