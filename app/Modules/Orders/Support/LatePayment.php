<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;

/**
 * Money that reached FLOREX after the order had expired or been cancelled
 * (MarkOrderPaidAction records it). Staff have to look at it and return it.
 */
final class LatePayment
{
    public static function isOn(object $order): bool
    {
        return in_array($order->status, [OrderStatus::Expired, OrderStatus::Cancelled], true)
            && $order->payment_status === PaymentStatus::Paid
            && $order->payment_method === PaymentMethod::Razorpay;
    }

    private function __construct() {}
}
