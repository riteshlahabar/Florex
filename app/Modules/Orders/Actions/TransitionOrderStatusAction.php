<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;

/**
 * The one place a status changes. It checks the move against the allow-list and
 * writes the history row in the same breath, so no transition can slip through
 * without appearing on the customer tracking timeline.
 */
class TransitionOrderStatusAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    /**
     * @param  array<string, mixed>  $extraAttributes
     *
     * @throws IllegalStatusTransitionException
     */
    public function handle(
        Order $order,
        OrderStatus $to,
        ?string $note = null,
        ?int $changedBy = null,
        array $extraAttributes = [],
        ?OrderActorType $actorType = null,
    ): Order {
        $from = $order->status;

        if (! $from->canTransitionTo($to)) {
            throw IllegalStatusTransitionException::between($from, $to);
        }

        $this->orders->update($order, ['status' => $to, ...$extraAttributes]);
        $this->history->record($order, $from, $to, $note, $changedBy, $actorType);

        return $order->refresh();
    }
}
