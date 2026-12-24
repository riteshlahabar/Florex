<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Data\GatewayRefund;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Exceptions\PaymentGatewayException;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\RefundRepository;

/**
 * Sends a pending refund to Razorpay, once. A test payment (RAZORPAY_BYPASS)
 * took no money, so its refund completes here without a gateway call; cash from
 * an old COD order is not Razorpay's to return.
 *
 * Runs from SendRefundJob, outside any transaction.
 */
class SendRefundAction
{
    public function __construct(
        private readonly RefundRepository $refunds,
        private readonly PaymentGateway $gateway,
        private readonly RecordRefundOutcomeAction $recordOutcome,
    ) {}

    /**
     * @throws PaymentGatewayException the job tries again
     */
    public function handle(int $refundId): void
    {
        $refund = $this->refunds->find($refundId);

        if ($refund === null
            || $refund->status !== RefundStatus::Pending
            || $refund->razorpay_refund_id !== null
            || $refund->method === Payment::METHOD_CASH) {
            return;
        }

        $paymentId = (string) $refund->payment->razorpay_payment_id;
        $amount = $refund->amount_paise->paise;

        $outcome = $refund->payment->isTest()
            ? new GatewayRefund(RecordTestPaymentAction::REFERENCE_PREFIX.'refund_'.$refund->id, $paymentId, $amount, 'processed')
            : $this->gateway->refund($paymentId, $amount, 'refund-'.$refund->id.'-'.$paymentId);

        $this->recordOutcome->handle($refund, $outcome);
    }
}
