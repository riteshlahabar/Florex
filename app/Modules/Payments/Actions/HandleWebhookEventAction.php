<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Data\GatewayPayment;
use Florex\Payments\Data\GatewayRefund;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Repositories\RefundRepository;
use Florex\Payments\Repositories\WebhookEventRepository;
use Illuminate\Support\Facades\Log;

/**
 * Acts on a stored Razorpay event, whose signature was checked on arrival. This
 * is the authoritative path: the customer may never have come back.
 *
 * An event about something FLOREX does not know is logged and closed; anything
 * that throws leaves the event unprocessed, to be run again.
 */
class HandleWebhookEventAction
{
    public function __construct(
        private readonly WebhookEventRepository $events,
        private readonly PaymentRepository $payments,
        private readonly RefundRepository $refunds,
        private readonly SettlePaymentAction $settle,
        private readonly RecordPaymentFailureAction $recordFailure,
        private readonly RecordRefundOutcomeAction $recordRefund,
    ) {}

    public function handle(int $webhookEventId): void
    {
        $event = $this->events->findUnprocessed($webhookEventId);

        if ($event === null) {
            return;
        }

        $payment = GatewayPayment::fromArray((array) data_get($event->payload, 'payload.payment.entity', []));
        $refund = GatewayRefund::fromArray((array) data_get($event->payload, 'payload.refund.entity', []));

        match ($event->event_type) {
            'payment.captured' => $this->captured($payment),
            'payment.failed' => $this->failed($payment),
            'refund.processed', 'refund.failed' => $this->refunded($refund),
            default => null,
        };

        $this->events->markProcessed($event);
    }

    private function captured(GatewayPayment $received): void
    {
        $payment = $this->paymentFor($received);

        if ($payment !== null) {
            $this->settle->handle($payment, $received);
        }
    }

    private function failed(GatewayPayment $received): void
    {
        $payment = $this->paymentFor($received);

        if ($payment !== null) {
            $this->recordFailure->handle($payment, $received);
        }
    }

    private function refunded(GatewayRefund $received): void
    {
        $refund = $this->refunds->findForGateway($received);

        if ($refund === null) {
            Log::warning('Razorpay reported a refund FLOREX did not ask for.', [
                'razorpay_refund_id' => $received->id,
                'razorpay_payment_id' => $received->paymentId,
            ]);

            return;
        }

        $this->recordRefund->handle($refund, $received);
    }

    private function paymentFor(GatewayPayment $received): ?Payment
    {
        $payment = $received->orderId === '' ? null : $this->payments->findByRazorpayOrderId($received->orderId);

        if ($payment === null) {
            Log::warning('Razorpay reported a payment for an unknown order.', [
                'razorpay_order_id' => $received->orderId,
                'razorpay_payment_id' => $received->id,
            ]);
        }

        return $payment;
    }
}
