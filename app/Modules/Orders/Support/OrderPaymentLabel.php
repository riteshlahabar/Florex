<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

/**
 * An order's payment in words for the customer. "Payment pending" would read as
 * something still owed on an order that has ended, and as something they still
 * have to do on an old cash on delivery order, so those two say what is true
 * instead.
 */
final class OrderPaymentLabel
{
    public static function for(Order $order): string
    {
        if ($order->payment_status !== PaymentStatus::Pending) {
            return $order->payment_status->label();
        }

        if (in_array($order->status, [OrderStatus::Rejected, OrderStatus::Cancelled, OrderStatus::Expired], true)) {
            return 'No payment taken';
        }

        return $order->payment_method === PaymentMethod::Cod
            ? 'Pay cash on delivery'
            : $order->payment_status->label();
    }

    private function __construct() {}
}
