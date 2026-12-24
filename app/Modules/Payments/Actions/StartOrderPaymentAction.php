<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Models\Order;
use Florex\Payments\Support\RazorpayConfig;

/**
 * Right after an order is placed: opens its Razorpay order, or - with
 * RAZORPAY_BYPASS on - records a test payment. The server's configuration
 * decides which; nothing in a request can.
 */
class StartOrderPaymentAction
{
    public function __construct(
        private readonly CreateRazorpayOrderAction $createRazorpayOrder,
        private readonly RecordTestPaymentAction $recordTestPayment,
    ) {}

    public function handle(Order $order): Order
    {
        if (RazorpayConfig::isBypassed()) {
            return $this->recordTestPayment->handle($order);
        }

        $this->createRazorpayOrder->handle($order);

        return $order;
    }
}
