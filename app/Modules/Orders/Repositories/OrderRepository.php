<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use DateTimeInterface;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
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
            ->with(['items.variant.product.images', 'slot'])
            ->where('user_id', $userId)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * How many orders the customer has, optionally only those in the given states.
     *
     * @param  array<int, OrderStatus>|null  $statuses
     */
    public function countForUser(int $userId, ?array $statuses = null): int
    {
        return Order::query()
            ->where('user_id', $userId)
            ->when($statuses !== null, fn ($query) => $query->whereIn('status', $statuses))
            ->count();
    }

    /**
     * Orders on their way for the customer dashboard - an unpaid online order
     * is not on its way yet, so it is left out.
     */
    public function countInProgressForUser(int $userId): int
    {
        return Order::query()
            ->where('user_id', $userId)
            ->whereIn('status', OrderStatus::inProgressStatuses())
            ->whereNot(fn ($query) => $query
                ->where('status', OrderStatus::AwaitingConfirmation)
                ->where('payment_method', PaymentMethod::Razorpay)
                ->where('payment_status', '!=', PaymentStatus::Paid))
            ->count();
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
            // Only orders an admin can act on: COD, or already paid online.
            // An unpaid online order is waiting for its customer, not for FLOREX.
            ->where(fn ($query) => $query
                ->where('payment_method', PaymentMethod::Cod)
                ->orWhere('payment_status', PaymentStatus::Paid))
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
            // Only orders an admin can act on: COD, or already paid online.
            // An unpaid online order is waiting for its customer, not for FLOREX.
            ->where(fn ($query) => $query
                ->where('payment_method', PaymentMethod::Cod)
                ->orWhere('payment_status', PaymentStatus::Paid))
            ->count();
    }

    public function lockForUpdate(int $orderId): ?Order
    {
        return Order::query()->whereKey($orderId)->lockForUpdate()->first();
    }

    /**
     * COD orders still waiting for an admin, placed before the cutoff. Ids
     * only; the Action locks and re-checks each one.
     *
     * @return array<int, int>
     */
    public function unapprovedCodOrderIdsPlacedBefore(DateTimeInterface $cutoff): array
    {
        return Order::query()
            ->where('status', OrderStatus::AwaitingConfirmation)
            ->where('payment_method', PaymentMethod::Cod)
            ->where('placed_at', '<=', $cutoff)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Ids only, unlocked: the expiry Action locks and re-checks each one.
     *
     * @return array<int, int>
     */
    public function unpaidOrderIdsPlacedBefore(DateTimeInterface $cutoff): array
    {
        return Order::query()
            ->where('status', OrderStatus::AwaitingConfirmation)
            ->where('payment_method', PaymentMethod::Razorpay)
            ->where('payment_status', '!=', PaymentStatus::Paid)
            ->where('placed_at', '<=', $cutoff)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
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

    /**
     * Orders placed in a window that count as sales, and what they took.
     *
     * @return array{count: int, total_paise: int}
     */
    public function salesBetween(DateTimeInterface $from, DateTimeInterface $to): array
    {
        $row = Order::query()
            ->whereIn('payment_status', PaymentStatus::revenueStatuses())
            ->whereBetween('placed_at', [$from, $to])
            ->selectRaw('count(*) as orders, coalesce(sum(total_paise), 0) as takings')
            ->first();

        return ['count' => (int) $row?->orders, 'total_paise' => (int) $row?->takings];
    }
}
