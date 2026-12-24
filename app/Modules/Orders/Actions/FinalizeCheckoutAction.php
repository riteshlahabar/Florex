<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Cart\Actions\ClearCartAction;
use Florex\Cart\Models\Cart;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Models\Order;
use Florex\Payments\Actions\StartOrderPaymentAction;

/**
 * Checkout's last step for both clients: place the order, empty the cart, then
 * start its payment. The last happens after the order is committed, because it
 * calls Razorpay; if that fails the order simply waits for Pay now.
 *
 * The cart is emptied for **every** placed order. Its goods
 * now live on the order as snapshots, with their stock and slot held there:
 *
 * - an online payment that fails is retried against the same order inside
 *   the payment window (MarkPaymentFailedAction leaves it awaiting payment),
 *   so the cart is not needed to pay again;
 * - nothing empties the cart once a payment is verified, so keeping it would
 *   leave a paying customer with a full cart, one tap from a second order
 *   that holds the same stock and slot twice;
 * - an order that expires unpaid releases its holds; the customer shops again.
 *
 * A refused placement throws before the cart is touched, so it is kept for
 * the next attempt.
 */
class FinalizeCheckoutAction
{
    public function __construct(
        private readonly PlaceOrderAction $placeOrder,
        private readonly ClearCartAction $clearCart,
        private readonly StartOrderPaymentAction $startPayment,
    ) {}

    public function handle(Cart $cart, PlaceOrderData $data): Order
    {
        $order = $this->placeOrder->handle($cart, $data);

        $this->clearCart->handle($cart);

        return $this->startPayment->handle($order);
    }
}
