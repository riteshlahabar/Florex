<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Data\GatewayPayment;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The one place a Razorpay payment becomes a paid order. The verify call, the
 * webhook and the reconciliation all end here, in any order and any number of
 * times: the row is locked, and one already verified is left alone.
 *
 * The caller vouches that the payment came from Razorpay; this checks that it
 * is captured and is for this order's amount and currency. Recording it and
 * marking the order paid commit together, so a failure leaves the payment
 * unverified for the next attempt.
 */
class SettlePaymentAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly MarkOrderPaidAction $markOrderPaid,
    ) {}

    /**
     * @return bool whether the payment is verified now
     */
    public function handle(Payment $payment, GatewayPayment $received, ?string $signature = null): bool
    {
        if (! $this->pays($payment, $received)) {
            Log::warning('A Razorpay payment does not match the order it was made for.', [
                'payment_id' => $payment->id,
                'razorpay_payment_id' => $received->id,
                'status' => $received->status,
                'expected_paise' => $payment->amount_paise->paise,
                'received_paise' => $received->amountPaise,
                'currency' => $received->currency,
            ]);

            return false;
        }

        return DB::transaction(function () use ($payment, $received, $signature): bool {
            $locked = $this->payments->lockForUpdate($payment->id);

            if ($locked === null || $locked->order === null) {
                return false;
            }

            if ($locked->verified_at !== null) {
                return true;
            }

            $this->payments->update($locked, [
                'razorpay_payment_id' => $received->id,
                'razorpay_signature' => $signature,
                'status' => PaymentStatus::Captured,
                'method' => $received->method === null ? null : mb_substr($received->method, 0, 16),
                'raw_payload' => $received->raw,
                'verified_at' => Carbon::now(),
            ]);

            $this->markOrderPaid->handle($locked->order);

            return true;
        });
    }

    private function pays(Payment $payment, GatewayPayment $received): bool
    {
        return $received->isCaptured()
            && $received->id !== ''
            && $received->orderId === $payment->razorpay_order_id
            && $received->amountPaise === $payment->amount_paise->paise
            && $received->currency === PaymentGateway::CURRENCY;
    }
}
