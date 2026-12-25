<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Collection;

class OrderStatusHistoryRepository
{
    /**
     * `$actorType` says which id space `$changedBy` belongs to - customers and
     * admins are separate tables, so the id on its own is ambiguous. It is the
     * last parameter so existing positional callers keep working.
     *
     * An id with no type is recorded as a customer, which is what every row
     * written before admins existed actually was.
     */
    public function record(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        ?string $note = null,
        ?int $changedBy = null,
        ?OrderActorType $actorType = null,
    ): OrderStatusHistory {
        return $order->statusHistory()->create([
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'note' => $note,
            'changed_by' => $changedBy,
            'changed_by_type' => match (true) {
                $actorType !== null => $actorType,
                $changedBy !== null => OrderActorType::Customer,
                default => OrderActorType::System,
            },
        ]);
    }

    /**
     * The customer tracking timeline, oldest first.
     *
     * @return Collection<int, OrderStatusHistory>
     */
    public function timeline(Order $order): Collection
    {
        return $order->statusHistory()
            // The actor is deliberately NOT loaded. This timeline feeds the
            // customer's own order tracking, and a customer has no business
            // knowing which member of staff touched their order. An admin audit
            // view that does need it calls OrderStatusHistory::actor() per row.

            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * The names behind a set of steps, for the admin history: two queries at
     * most, however many steps there are.
     *
     * @param  Collection<int, OrderStatusHistory>  $entries
     * @return array{customer: array<int, string|null>, admin: array<int, string|null>}
     */
    public function actorNames(Collection $entries): array
    {
        $ids = fn (OrderActorType $type): array => $entries
            ->where('changed_by_type', $type)
            ->pluck('changed_by')
            ->filter()
            ->unique()
            ->all();

        $customers = $ids(OrderActorType::Customer);
        $admins = $ids(OrderActorType::Admin);

        return [
            'customer' => $customers === [] ? [] : User::query()->whereKey($customers)->pluck('name', 'id')->all(),
            'admin' => $admins === [] ? [] : AdminUser::query()->whereKey($admins)->pluck('name', 'id')->all(),
        ];
    }

    /**
     * Who made a transition. `changed_by` points at `users` or `admin_users`
     * depending on `changed_by_type`, so no single relation can resolve it.
     * Null for a system transition, or a row older than the discriminator:
     * no identity is guessed.
     */
    public function actorOf(OrderStatusHistory $entry): User|AdminUser|null
    {
        if ($entry->changed_by === null) {
            return null;
        }

        return match ($entry->changed_by_type) {
            OrderActorType::Customer => User::query()->find($entry->changed_by),
            OrderActorType::Admin => AdminUser::query()->find($entry->changed_by),
            default => null,
        };
    }
}
