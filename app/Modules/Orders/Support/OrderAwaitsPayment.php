<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

/**
 * An online order placed but not yet paid. Its order status is
 * awaiting_confirmation like a COD order's, but it is waiting for the
 * customer's payment, not for FLOREX - so customers see the "awaiting payment"
 * wording, admins cannot accept it, and the customer cannot cancel it (it
 * simply expires).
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
     * The customer-facing wording: "awaiting payment" for an unpaid online
     * order, otherwise the status's own label.
     */
    public static function label(Order $order): string
    {
        return OrderStatusLabel::for(self::check($order) ? 'pending_payment' : $order->status);
    }
}
