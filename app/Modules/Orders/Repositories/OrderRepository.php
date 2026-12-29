<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use App\Support\Admin\Reports\ReportPeriod;
use DateTimeInterface;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\SaleRule;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderRepository
{
    /**
     * Must be called inside the placement transaction. The insert waits for a
     * deletion of the account that is under way, and the account's row stays
     * after it (D-27a), so it is looked at once more here: a deleted account must
     * not get a new name, number and address. The answer is the one that any
     * later request of that account gets.
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws AuthenticationException
     */
    public function create(array $attributes): Order
    {
        $order = Order::query()->create($attributes);

        if ($order->user()->sharedLock()->value('deleted_at') !== null) {
            throw new AuthenticationException;
        }

        return $order;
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
     * Orders still holding stock and a slot place without being settled:
     * awaiting confirmation with payment pending. Capped per customer at
     * placement.
     */
    public function countOpenUnpaidForUser(int $userId): int
    {
        return Order::query()
            ->where('user_id', $userId)
            ->where('status', OrderStatus::AwaitingConfirmation)
            ->where('payment_status', PaymentStatus::Pending)
            ->count();
    }

    /**
     * How many paid orders nobody has started yet (rule 5).
     */
    public function newPaidCount(): int
    {
        return Order::query()->newPaid()->count();
    }

    /**
     * The newest paid orders nobody has started yet (rule 5), for the
     * dashboard's New orders card. Never an unpaid order.
     *
     * @return Collection<int, Order>
     */
    public function newestNewPaid(int $limit): Collection
    {
        return Order::query()
            ->newPaid()
            ->with(['items', 'slot'])
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function lockForUpdate(int $orderId): ?Order
    {
        return Order::query()->whereKey($orderId)->lockForUpdate()->first();
    }

    /**
     * Locks the order's row and brings the given model up to date with it, so a
     * decision is made on what is stored now and not on what the page read. Call
     * it first in a transaction, before any slot or stock row is locked.
     */
    public function lockFresh(Order $order): Order
    {
        $stored = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

        return $order->setRawAttributes($stored->getAttributes(), sync: true)
            ->unsetRelation('slot')
            ->unsetRelation('deliveryStaff');
    }

    /**
     * For staff, so not scoped to a customer. Unknown numbers are left out.
     *
     * @param  array<int, string>  $orderNumbers
     * @return Collection<int, Order>
     */
    public function findManyByNumber(array $orderNumbers): Collection
    {
        return Order::query()->whereIn('order_number', $orderNumbers)->orderBy('id')->get();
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
     * reach the product. Scoped to the customer, and to received orders only -
     * having paid is not the same as having received the flowers.
     */
    public function deliveredOrderIdContainingProduct(int $userId, int $productId): ?int
    {
        $id = Order::query()
            ->where('user_id', $userId)
            ->whereIn('status', OrderStatus::receivedStatuses())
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
     *
     * Only verified payments are loaded: a Razorpay order nobody paid is not
     * money, and the payment box must not list it as one.
     */
    public function findByNumberForAdmin(string $orderNumber): ?Order
    {
        return Order::query()
            ->with([
                'items', 'slot', 'user', 'coupon', 'statusHistory', 'deliveryStaff',
                'internalNotes' => fn ($notes) => $notes->with('author')->latest('id'),
                'deliveryAttempts' => fn ($attempts) => $attempts->with(['staff', 'slot', 'recordedBy'])->orderBy('id'),
                'deliveryAssignments' => fn ($changes) => $changes->with(['fromStaff', 'toStaff', 'assignedBy'])->orderBy('id'),
                'payments' => fn ($payments) => $payments->whereNotNull('verified_at'),
                'payments.refunds',
            ])
            ->where('order_number', $orderNumber)
            ->first();
    }

    /**
     * The sales among the orders placed in these days, and what they took
     * (SaleRule): the same figures as the sales report.
     *
     * @return array{count: int, total_paise: int}
     */
    public function salesIn(ReportPeriod $period, string $kind = SaleRule::REAL): array
    {
        $sales = DB::table('orders')
            ->whereRaw(SaleRule::isSale())
            ->selectRaw('count(*) as sales_count, coalesce(sum(orders.total_paise), 0) as sales_sum');

        $period->within($sales, 'orders.placed_at');
        $row = SaleRule::only($sales, $kind)->first();

        return ['count' => (int) $row?->sales_count, 'total_paise' => (int) $row?->sales_sum];
    }

    /**
     * How many orders there are in each status now, whenever they were placed. A
     * status without orders is left out.
     *
     * @return array<string, int> status => orders
     */
    public function countByStatus(): array
    {
        return DB::table('orders')
            ->groupBy('status')
            ->selectRaw('status, count(*) as orders_count')
            ->pluck('orders_count', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }
}
