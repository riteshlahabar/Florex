<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Florex\Payments\Enums\PaymentStatus as GatewayStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A COD order becomes paid only when the cash is actually collected - an admin
 * records it. The collection is also written to the payments table (method
 * cash), so payment history, refunds and reports treat it like any payment.
 * Never available for online orders, and never on an order that was rejected,
 * cancelled or expired.
 */
class MarkCashCollectedAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
        private readonly PaymentRepository $payments,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Order $order, int $adminId): Order
    {
        $collectable = [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Packed, OrderStatus::Dispatched, OrderStatus::Delivered];

        if ($order->payment_method !== PaymentMethod::Cod
            || $order->payment_status !== PaymentStatus::Pending
            || ! in_array($order->status, $collectable, true)) {
            throw ValidationException::withMessages([
                'payment' => 'Cash can be marked collected only on an accepted cash-on-delivery order that is not yet paid.',
            ]);
        }

        return DB::transaction(function () use ($order, $adminId): Order {
            $this->orders->update($order, ['payment_status' => PaymentStatus::Paid]);
            $this->payments->create([
                'order_id' => $order->id,
                'amount_paise' => $order->total_paise->paise,
                'status' => GatewayStatus::Captured,
                'method' => Payment::METHOD_CASH,
                'raw_payload' => ['recorded_by_admin_id' => $adminId],
                'verified_at' => now(),
            ]);
            $this->history->record($order, $order->status, $order->status, 'Cash collected.', $adminId, OrderActorType::Admin);

            return $order->refresh();
        });
    }
}
