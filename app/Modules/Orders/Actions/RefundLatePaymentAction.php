<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Florex\Payments\Actions\IssueRefundAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An admin's decision on a payment that arrived after its order expired: ask
 * Razorpay to return it. Payment status becomes refund_pending - never
 * refunded until the gateway reports the refund processed. The order stays
 * expired either way.
 */
class RefundLatePaymentAction
{
    public function __construct(
        private readonly IssueRefundAction $issueRefund,
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Order $order, int $adminId, string $reason): Order
    {
        if ($order->status !== OrderStatus::Expired || $order->payment_status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['late_payment' => 'Only a payment received after expiry can be refunded here.']);
        }

        return DB::transaction(function () use ($order, $adminId, $reason): Order {
            if ($this->issueRefund->handle((int) $order->id, $reason) === null) {
                throw ValidationException::withMessages(['late_payment' => 'No verified payment was found to refund.']);
            }

            $this->orders->update($order, ['payment_status' => PaymentStatus::RefundPending]);
            $this->history->record($order, $order->status, $order->status, 'Late payment refund requested: '.$reason, $adminId, OrderActorType::Admin);

            return $order->refresh();
        });
    }
}
