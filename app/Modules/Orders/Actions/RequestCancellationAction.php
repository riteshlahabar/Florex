<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderCancellationRequested;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Once FLOREX has started on an order (processing up to delivery assigned), the
 * customer can no longer cancel it outright - they ask, and an admin approves (a
 * normal admin cancellation) or declines. The request is kept on the order and in its
 * history.
 */
class RequestCancellationAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    /**
     * @throws OrderNotCancellableException
     */
    public function handle(Order $order, int $customerId, string $reason): Order
    {
        if (! in_array($order->status, OrderStatus::cancellationRequestStatuses(), true)) {
            throw OrderNotCancellableException::becauseOfStatus();
        }

        if ($order->cancellation_requested_at !== null) {
            return $order;
        }

        return DB::transaction(function () use ($order, $customerId, $reason): Order {
            // Two clicks at once make one request.
            $order = $this->orders->lockFresh($order);

            if (! in_array($order->status, OrderStatus::cancellationRequestStatuses(), true)) {
                throw OrderNotCancellableException::becauseOfStatus();
            }

            if ($order->cancellation_requested_at !== null) {
                return $order;
            }

            $this->orders->update($order, [
                'cancellation_requested_at' => Carbon::now(),
                'cancellation_request_reason' => $reason,
            ]);

            $this->history->record($order, $order->status, $order->status, 'Cancellation requested: '.$reason, $customerId, OrderActorType::Customer);

            $order->refresh();

            event(new OrderCancellationRequested($order, $reason));

            return $order;
        });
    }
}
