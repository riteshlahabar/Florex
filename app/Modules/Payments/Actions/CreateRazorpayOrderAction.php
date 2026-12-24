<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Models\Order;
use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Exceptions\PaymentGatewayException;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Illuminate\Support\Facades\Log;

/**
 * The Razorpay order a customer pays, reusing the one already opened for the
 * same amount. Its receipt is the FLOREX order number, so both sides line up.
 *
 * Null when Razorpay cannot be reached: the order keeps waiting for its
 * payment and Pay now tries again. Call it outside any transaction.
 */
class CreateRazorpayOrderAction
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly PaymentRepository $payments,
    ) {}

    public function handle(Order $order): ?Payment
    {
        $open = $this->payments->findOpenForOrder($order->id);

        if ($open !== null && $open->amount_paise->equals($order->total_paise)) {
            return $open;
        }

        try {
            $razorpayOrderId = $this->gateway->createOrder($order->order_number, $order->total_paise->paise);
        } catch (PaymentGatewayException $e) {
            Log::error('The Razorpay order could not be created.', [
                'order_number' => $order->order_number,
                'reason' => $e->getMessage(),
            ]);

            return null;
        }

        return $this->payments->open($order, $razorpayOrderId);
    }
}
