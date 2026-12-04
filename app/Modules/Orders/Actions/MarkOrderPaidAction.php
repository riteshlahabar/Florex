<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderAwaitingConfirmation;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;

/**
 * Called by Payments once a payment is verified server-side (rule 3).
 *
 * A paid order is not a confirmed sale: it moves straight on into
 * awaiting_confirmation, where a human at FLOREX accepts or rejects it (rule 5).
 * Idempotent, because the client return and the webhook can both arrive.
 */
class MarkOrderPaidAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly OrderRepository $orders,
    ) {}

    public function handle(Order $order): Order
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            return $order;
        }

        return DB::transaction(function () use ($order): Order {
            $order = $this->transition->handle(
                $order,
                OrderStatus::Paid,
                'Payment verified.',
                null,
                ['payment_status' => PaymentStatus::Paid],
            );

            $order = $this->transition->handle(
                $order,
                OrderStatus::AwaitingConfirmation,
                'Waiting for FLOREX to confirm stock and date.',
            );

            event(new OrderAwaitingConfirmation($order));

            return $order;
        });
    }
}
