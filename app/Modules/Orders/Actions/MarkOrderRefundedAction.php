<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Illuminate\Support\Facades\DB;

/**
 * Called by Payments once a refund is processed: refund_pending becomes
 * refunded, and never anything else. The order status does not change.
 */
class MarkOrderRefundedAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = $this->orders->lockForUpdate((int) $order->getKey());

            if ($locked === null || $locked->payment_status !== PaymentStatus::RefundPending) {
                return;
            }

            $this->orders->update($locked, ['payment_status' => PaymentStatus::Refunded]);
            $this->history->record($locked, $locked->status, $locked->status, 'Refund completed.');
        });
    }
}
