<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;

/**
 * An online order placed but not yet paid. Its order status is
 * awaiting_confirmation, but it is waiting for the customer's payment, not for
 * FLOREX - so customers see the "awaiting payment" wording, admins cannot
 * accept it, and the customer cannot cancel it (it simply expires).
 */
final class OrderAwaitsPayment
{
    public static function check(Order $order): bool
    {
        return $order->status === OrderStatus::AwaitingConfirmation
            && $order->payment_method === PaymentMethod::Razorpay
            && $order->payment_status !== PaymentStatus::Paid;
    }

    /**
     * The order's status in words, for customers and staff: "awaiting payment"
     * for an unpaid online order, otherwise the status's own label.
     */
    public static function label(Order $order): string
    {
        return OrderStatusLabel::for(self::check($order) ? 'pending_payment' : $order->status);
    }

    /**
     * One step of the customer's timeline in words. An online order that was
     * never paid waited for its payment, not for FLOREX - also once it expired
     * or was cancelled. Wording only: the history keeps the status it recorded.
     */
    public static function stepLabel(OrderStatusHistory $step): string
    {
        $waitedForPayment = $step->to_status === OrderStatus::AwaitingConfirmation->value
            && $step->order->payment_method === PaymentMethod::Razorpay
            && in_array($step->order->payment_status, [PaymentStatus::Pending, PaymentStatus::Failed], true);

        return OrderStatusLabel::for($waitedForPayment ? 'pending_payment' : $step->to_status);
    }
}
