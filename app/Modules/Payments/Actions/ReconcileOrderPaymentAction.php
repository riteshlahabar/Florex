<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Exceptions\PaymentGatewayException;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Support\RazorpayConfig;
use Illuminate\Support\Facades\Log;

/**
 * Asks Razorpay whether an unpaid order has in fact been paid, and settles it
 * if so: before the order expires, before it is paid again, and from the
 * scheduled sweep. When Razorpay cannot be asked nothing changes.
 *
 * Call it outside any transaction.
 */
class ReconcileOrderPaymentAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly PaymentGateway $gateway,
        private readonly SettlePaymentAction $settle,
    ) {}

    /**
     * @return bool whether a payment was found and settled
     */
    public function handle(int $orderId): bool
    {
        $payment = RazorpayConfig::canCallGateway() ? $this->payments->findOpenForOrder($orderId) : null;

        if ($payment === null) {
            return false;
        }

        try {
            $attempts = $this->gateway->paymentsForOrder((string) $payment->razorpay_order_id);
        } catch (PaymentGatewayException $e) {
            Log::warning('A payment could not be checked with Razorpay.', ['payment_id' => $payment->id, 'reason' => $e->getMessage()]);

            return false;
        }

        foreach ($attempts as $attempt) {
            if ($attempt->isCaptured() && $this->settle->handle($payment, $attempt)) {
                return true;
            }
        }

        return false;
    }
}
