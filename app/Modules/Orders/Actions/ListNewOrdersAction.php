<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The dashboard's New orders card (rule 5): the newest orders an admin may
 * confirm or cancel - cash on delivery, or online and already paid, the same
 * rule as ConfirmOrderAction. An unpaid online order waits for its payment and
 * is never listed. The rest are one click away on the filtered All orders list.
 */
class ListNewOrdersAction
{
    public const LIMIT = 10;

    public function __construct(private readonly OrderRepository $orders) {}

    /**
     * @return Collection<int, Order>
     */
    public function handle(int $limit = self::LIMIT): Collection
    {
        return $this->orders->newestAwaitingAdminDecision($limit);
    }
}
