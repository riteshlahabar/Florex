<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Exceptions\OnlinePaymentUnavailableException;
use Florex\Orders\Exceptions\OrderNotPayableException;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\PaymentWindow;
use Florex\Payments\Actions\CreateRazorpayOrderAction;
use Florex\Payments\Actions\ReconcileOrderPaymentAction;
use Florex\Payments\Support\RazorpayConfig;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Pay now: the customer opens, or opens again, the payment of an order still
 * inside its payment window.
 *
 * Razorpay is asked first whether the order was paid after all, so a customer
 * whose first payment went unnoticed is never asked for a second one; the order
 * then comes back paid. It never records a test payment: with RAZORPAY_BYPASS
 * on that happens at placement only.
 */
class PayOrderAction
{
    public function __construct(
        private readonly GetOrderTrackingAction $getTracking,
        private readonly PaymentWindow $window,
        private readonly ReconcileOrderPaymentAction $reconcile,
        private readonly CreateRazorpayOrderAction $createRazorpayOrder,
    ) {}

    /**
     * @throws ModelNotFoundException somebody else's order looks missing
     * @throws OrderNotPayableException
     * @throws OnlinePaymentUnavailableException
     */
    public function handle(string $orderNumber, int $userId): Order
    {
        $order = $this->getTracking->handle($orderNumber, $userId)['order'];

        $this->assertPayable($order);

        if (! RazorpayConfig::takesRealPayments()) {
            throw OnlinePaymentUnavailableException::make();
        }

        if ($this->reconcile->handle($order->id)) {
            return $order->refresh();
        }

        $this->createRazorpayOrder->handle($order);

        return $order;
    }

    /**
     * @throws OrderNotPayableException
     */
    private function assertPayable(Order $order): void
    {
        if (OrderAwaitsPayment::check($order) && ! $this->window->hasClosed($order)) {
            return;
        }

        throw match (true) {
            $order->payment_method !== PaymentMethod::Razorpay => OrderNotPayableException::notOnline(),
            in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Rejected], true) => OrderNotPayableException::cancelled(),
            $order->status === OrderStatus::Expired, OrderAwaitsPayment::check($order) => OrderNotPayableException::expired(),
            default => OrderNotPayableException::alreadyPaid(),
        };
    }
}
