<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;

/**
 * Who made each step of an order, in words, for the admin order page only: a
 * customer is never told which member of staff touched their order.
 */
class OrderStepActors
{
    public function __construct(private readonly OrderStatusHistoryRepository $history) {}

    /**
     * @return array<int, string> history row id => who
     */
    public function for(Order $order): array
    {
        $names = $this->history->actorNames($order->statusHistory);

        return $order->statusHistory
            ->mapWithKeys(fn (OrderStatusHistory $step): array => [$step->id => $this->words($step, $names)])
            ->all();
    }

    /**
     * @param  array{customer: array<int, string|null>, admin: array<int, string|null>}  $names
     */
    private function words(OrderStatusHistory $step, array $names): string
    {
        return match ($step->changed_by_type) {
            OrderActorType::Admin => ($names['admin'][$step->changed_by] ?? 'Unknown').' (staff)',
            OrderActorType::Customer => ($names['customer'][$step->changed_by] ?? 'Unknown').' (customer)',
            OrderActorType::System => 'System',
            // Written before the actor was recorded: nobody is guessed.
            null => 'Not recorded',
        };
    }
}
