<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Delivery\Actions\ReleaseSlotAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Payment never completed. The held delivery place is given back immediately -
 * without that, capacity leaks and slots look full when they are not.
 */
class MarkPaymentFailedAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly ReleaseSlotAction $releaseSlot,
    ) {}

    public function handle(Order $order, ?string $note = null): Order
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            return $order;
        }

        return DB::transaction(function () use ($order, $note): Order {
            $this->releaseSlot->handle($order->delivery_date->toImmutable(), $order->delivery_slot_id);

            return $this->transition->handle(
                $order,
                OrderStatus::PaymentFailed,
                $note ?? 'Payment was not completed.',
                null,
                ['payment_status' => PaymentStatus::Failed],
            );
        });
    }
}
