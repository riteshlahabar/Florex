<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Illuminate\Support\Facades\DB;

/**
 * Called by Payments once a payment is verified server-side.
 *
 * - An online order still awaiting confirmation is confirmed automatically:
 *   payment becomes paid and the order confirmed, taking its stock. An earlier
 *   failed attempt does not block this - the customer may retry in the window.
 * - A payment that lands after the order expired is recorded (payment paid)
 *   but the order stays expired and is flagged for an admin, who decides on
 *   the refund. It is never confirmed and never refunded automatically.
 *
 * Idempotent, because the client return and the webhook can both arrive: the
 * row is locked and re-read, and an order already handled is left alone.
 */
class MarkOrderPaidAction
{
    public const LATE_PAYMENT_NOTE = 'Payment received after the order expired - needs admin review.';

    public function __construct(
        private readonly ConfirmOrderAction $confirm,
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = $this->orders->lockForUpdate((int) $order->getKey()) ?? $order;

            if ($locked->payment_method !== PaymentMethod::Razorpay || $locked->payment_status === PaymentStatus::Paid) {
                return $locked;
            }

            if ($locked->status === OrderStatus::Expired) {
                $this->orders->update($locked, ['payment_status' => PaymentStatus::Paid]);
                $this->history->record($locked, OrderStatus::Expired, OrderStatus::Expired, self::LATE_PAYMENT_NOTE);

                return $locked->refresh();
            }

            if ($locked->status !== OrderStatus::AwaitingConfirmation) {
                return $locked;
            }

            return $this->confirm->handle(
                $locked,
                null,
                'Payment verified - order confirmed.',
                ['payment_status' => PaymentStatus::Paid],
            );
        });
    }
}
