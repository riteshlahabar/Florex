<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Order
    {
        return Order::query()->create($attributes);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createItems(Order $order, array $items): void
    {
        $order->items()->createMany($items);
    }

    /**
     * Writes server-computed columns, the lifecycle ones included:
     * confirmed_at, rejected_at, cancelled_at, delivered_at, rejection_reason,
     * confirmed_by and rejected_by. Those are deliberately absent from the
     * model's $fillable so that no request payload can ever set them - which is
     * exactly why this write has to bypass the guard.
     *
     * Only ever pass an explicit, server-built array here, never request data.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Order $order, array $attributes): void
    {
        $order->forceFill($attributes)->save();
    }

    /**
     * Scoped to the owner: an order the caller does not own must look missing,
     * not forbidden, so /{id} routes leak nothing.
     */
    public function findForUser(int $orderId, int $userId): ?Order
    {
        return Order::query()
            ->with(['items', 'statusHistory', 'slot'])
            ->whereKey($orderId)
            ->where('user_id', $userId)
            ->first();
    }

    public function findByNumberForUser(string $orderNumber, int $userId): ?Order
    {
        return Order::query()
            ->with(['items', 'statusHistory', 'slot'])
            ->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginateForUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items', 'slot'])
            ->where('user_id', $userId)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * The admin confirmation queue - the oldest order first, because an
     * unattended queue means paying customers waiting.
     *
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginateAwaitingConfirmation(int $perPage = 20): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items', 'slot', 'user'])
            ->where('status', OrderStatus::AwaitingConfirmation)
            ->orderBy('placed_at')
            ->paginate($perPage);
    }

    /**
     * How many paid customers are waiting on a human (rule 5).
     *
     * A count, not `paginateAwaitingConfirmation(1)->total()`: that eager-loads
     * items, slot and user for a row nobody reads, only to throw the row away
     * and keep the number.
     */
    public function awaitingConfirmationCount(): int
    {
        return Order::query()
            ->where('status', OrderStatus::AwaitingConfirmation)
            ->count();
    }

    public function lockForUpdate(int $orderId): ?Order
    {
        return Order::query()->whereKey($orderId)->lockForUpdate()->first();
    }

    /**
     * The most recent delivered order in which this customer received this
     * product, or null. Backs the verified-review badge.
     *
     * Order items record a variant, so this joins through product_variants to
     * reach the product. Scoped to the customer, and to Delivered only - having
     * paid is not the same as having received the flowers.
     */
    public function deliveredOrderIdContainingProduct(int $userId, int $productId): ?int
    {
        $id = Order::query()
            ->where('user_id', $userId)
            ->where('status', OrderStatus::Delivered)
            ->whereHas(
                'items',
                fn ($items) => $items->whereHas(
                    'variant',
                    fn ($variant) => $variant->where('product_id', $productId)
                )
            )
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The admin orders list: every order, with an optional status filter the
     * admin chooses.
     *
     * Deliberately **unfiltered by default**. The confirmation queue is a
     * separate, deliberately narrow read; this one must not inherit its scope,
     * because rule 5 makes confirmation a *step* and an order that has been
     * confirmed would otherwise vanish from the panel entirely - leaving staff
     * unable to look up an order a customer phones about.
     *
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginateForAdmin(
        ?OrderStatus $status = null,
        ?string $search = null,
        int $perPage = 25,
    ): LengthAwarePaginator {
        $query = Order::query()
            ->with(['items', 'slot', 'user'])
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->when($search !== null && $search !== '', function ($q) use ($search): void {
                // Bound parameters throughout - an order number or a phone
                // number typed by staff is still input.
                $q->where(function ($inner) use ($search): void {
                    $inner->where('order_number', 'like', '%'.$search.'%')
                        ->orWhere('recipient_phone', 'like', '%'.$search.'%')
                        ->orWhere('recipient_name', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('placed_at')
            ->orderByDesc('id');

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * One order for the admin detail screen - **not** scoped to a customer,
     * unlike `findByNumberForUser`. Staff legitimately read any order; the
     * route is gated on the orders.view ability instead.
     */
    public function findByNumberForAdmin(string $orderNumber): ?Order
    {
        return Order::query()
            ->with(['items', 'slot', 'user', 'coupon', 'statusHistory'])
            ->where('order_number', $orderNumber)
            ->first();
    }
}
