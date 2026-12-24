<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Models\Order;
use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Exceptions\PaymentGatewayException;
use Florex\Payments\Exceptions\PaymentPendingException;
use Florex\Payments\Exceptions\PaymentVerificationFailedException;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Support\RazorpaySignature;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

/**
 * The customer came back from Razorpay with a payment id and a signature.
 *
 * The signature proves the pair came from Razorpay, not that the money is
 * there, so the payment itself is then asked for and must be captured for the
 * full amount. A repeated call changes nothing.
 */
class VerifyPaymentAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly PaymentGateway $gateway,
        private readonly SettlePaymentAction $settle,
    ) {}

    /**
     * @throws ModelNotFoundException the payment is not this customer's
     * @throws PaymentVerificationFailedException
     * @throws PaymentPendingException
     */
    public function handle(int $userId, string $razorpayOrderId, string $razorpayPaymentId, string $signature): Order
    {
        $payment = $this->payments->findByRazorpayOrderIdForUser($razorpayOrderId, $userId)
            ?? throw (new ModelNotFoundException)->setModel(Payment::class);

        if (! RazorpaySignature::isValidPayment((string) $payment->razorpay_order_id, $razorpayPaymentId, $signature)) {
            Log::warning('A payment came back with a wrong signature.', [
                'payment_id' => $payment->id,
                'razorpay_payment_id' => $razorpayPaymentId,
            ]);

            throw PaymentVerificationFailedException::make();
        }

        if ($payment->verified_at === null) {
            $this->settle($payment, $razorpayPaymentId, $signature);
        }

        return $payment->order()->firstOrFail();
    }

    private function settle(Payment $payment, string $razorpayPaymentId, string $signature): void
    {
        try {
            $received = $this->gateway->fetchPayment($razorpayPaymentId);
        } catch (PaymentGatewayException $e) {
            Log::error('A signed payment could not be checked with Razorpay.', ['payment_id' => $payment->id, 'reason' => $e->getMessage()]);

            throw PaymentPendingException::make();
        }

        if ($received->isAuthorized()) {
            throw PaymentPendingException::make();
        }

        if (! $this->settle->handle($payment, $received, $signature)) {
            throw PaymentVerificationFailedException::make();
        }
    }
}
