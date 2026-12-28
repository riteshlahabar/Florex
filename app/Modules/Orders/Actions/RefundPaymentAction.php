<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Florex\Orders\Support\PaymentRefundRule;
use Florex\Payments\Actions\CreateRefundAction;
use Florex\Payments\Events\RefundRequested;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A member of staff asks for a payment to be returned: one that arrived after
 * its order expired or was cancelled, or one whose refund failed
 * (PaymentRefundRule). Used by the payment page and by "Refund late payment" on
 * the order.
 *
 * The order reads refund_pending - never refunded until the refund is
 * processed - and its own status does not change.
 */
class RefundPaymentAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly CreateRefundAction $createRefund,
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Payment $payment, int $adminId, string $reason): Refund
    {
        return DB::transaction(function () use ($payment, $adminId, $reason): Refund {
            // The payment's lock comes first, before anything is read: a second
            // request waits here and then sees the first one's refund. Payment
            // before order, as settling and cancelling do.
            $locked = $this->payments->lockForUpdate($payment->id);
            $order = $locked === null ? null : $this->orders->lockForUpdate((int) $locked->order_id);

            if ($locked === null || $order === null) {
                throw ValidationException::withMessages(['refund' => 'This payment no longer exists.']);
            }

            $refusal = PaymentRefundRule::refusal($locked->setRelation('order', $order));
            $refund = $refusal === null ? $this->createRefund->handle($locked, $reason, $adminId) : null;

            if ($refund === null) {
                throw ValidationException::withMessages(['refund' => $refusal ?? 'Nothing is left to refund.']);
            }

            $this->orders->update($order, ['payment_status' => PaymentStatus::RefundPending]);
            $this->history->record($order, $order->status, $order->status, 'Refund requested: '.$reason, $adminId, OrderActorType::Admin);

            event(new RefundRequested($refund));

            return $refund;
        });
    }
}
