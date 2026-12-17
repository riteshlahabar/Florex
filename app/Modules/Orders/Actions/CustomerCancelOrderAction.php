<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;

/**
 * What "cancel" means to a customer, on the website and in the app alike:
 *
 * - before processing starts: the order is cancelled straight away;
 * - processing or packed: a cancellation request goes to FLOREX instead;
 * - later than that: refused.
 */
class CustomerCancelOrderAction
{
    public function __construct(
        private readonly CancelOrderAction $cancel,
        private readonly RequestCancellationAction $request,
    ) {}

    /**
     * @throws OrderNotCancellableException
     */
    public function handle(Order $order, int $customerId, ?string $reason): Order
    {
        if (in_array($order->status, OrderStatus::cancellationRequestStatuses(), true)) {
            return $this->request->handle($order, $customerId, $reason ?? 'Customer asked to cancel.');
        }

        return $this->cancel->handle($order, cancelledBy: $customerId, reason: $reason, byAdmin: false);
    }
}
