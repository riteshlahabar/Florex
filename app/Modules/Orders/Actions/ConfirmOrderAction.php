<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Catalog\Actions\DeductVariantStockAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderConfirmed;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderQuantities;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Turns an order into a confirmed sale and takes its stock.
 *
 * Two paths reach it, both from awaiting_confirmation: a verified Razorpay
 * payment confirming its order automatically (MarkOrderPaidAction, as the
 * system actor), and an admin accepting an order paid before that was
 * automatic. Only now may customer-facing copy call the order confirmed.
 */
class ConfirmOrderAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly DeductVariantStockAction $deductStock,
    ) {}

    /**
     * @param  array<string, mixed>  $extraAttributes
     *
     * @throws IllegalStatusTransitionException
     */
    public function handle(
        Order $order,
        ?int $adminId,
        ?string $note = null,
        array $extraAttributes = [],
    ): Order {
        // An unpaid order is never an admin's to accept - its payment confirms
        // it. The payment path itself is only for a Razorpay order.
        $allowed = $order->status === OrderStatus::AwaitingConfirmation && ($adminId !== null
            ? $order->payment_status === PaymentStatus::Paid
            : $order->payment_method === PaymentMethod::Razorpay);

        if (! $allowed) {
            throw IllegalStatusTransitionException::between($order->status, OrderStatus::Confirmed);
        }

        return DB::transaction(function () use ($order, $adminId, $note, $extraAttributes): Order {
            $order = $this->transition->handle(
                $order,
                OrderStatus::Confirmed,
                $note ?? 'Stock and delivery date confirmed by FLOREX.',
                $adminId,
                ['confirmed_at' => Carbon::now(), 'confirmed_by' => $adminId, ...$extraAttributes],
                // Tagged as staff when an admin acted: `changed_by` would
                // otherwise read back as the customer who shares this id.
                $adminId !== null ? OrderActorType::Admin : OrderActorType::System,
            );

            // The one place stock comes down: placing an order spends none and
            // rejecting, cancelling or expiring one before this spends none.
            // Inside the transaction: a transition that is refused must not
            // leave the catalogue short.
            $this->deductStock->handle(OrderQuantities::for($order), $order->order_number);

            event(new OrderConfirmed($order));

            return $order;
        });
    }
}
