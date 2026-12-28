<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderPaid;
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
 *   the refund. It is never confirmed and never refunded automatically. One
 *   that lands after an admin cancelled the unpaid order is recorded the same
 *   way, so money FLOREX holds never reads as "no payment taken".
 *
 * Idempotent, because the client return and the webhook can both arrive: the
 * row is locked and re-read, and an order already handled is left alone.
 */
class MarkOrderPaidAction
{
    public const LATE_PAYMENT_NOTE = 'Payment received after the order expired - needs admin review.';

    public const CANCELLED_PAYMENT_NOTE = 'Payment received after the order was cancelled - needs admin review.';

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

            if (in_array($locked->status, [OrderStatus::Expired, OrderStatus::Cancelled], true)) {
                return $this->recordLate($locked);
            }

            if ($locked->status !== OrderStatus::AwaitingConfirmation) {
                return $locked;
            }

            $confirmed = $this->confirm->handle(
                $locked,
                null,
                'Payment verified - order confirmed.',
                ['payment_status' => PaymentStatus::Paid],
            );

            event(new OrderPaid($confirmed));

            return $confirmed;
        });
    }

    private function recordLate(Order $order): Order
    {
        // Already being refunded, or refunded: that is newer than this news.
        if (! in_array($order->payment_status, [PaymentStatus::Pending, PaymentStatus::Failed], true)) {
            return $order;
        }

        $this->orders->update($order, ['payment_status' => PaymentStatus::Paid]);
        $this->history->record(
            $order,
            $order->status,
            $order->status,
            $order->status === OrderStatus::Expired ? self::LATE_PAYMENT_NOTE : self::CANCELLED_PAYMENT_NOTE,
        );

        $order->refresh();

        event(new OrderPaid($order, late: true));

        return $order;
    }
}
