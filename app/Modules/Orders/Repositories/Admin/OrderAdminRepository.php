<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every order, whatever state it is in - **not** scoped to a customer. Staff
 * legitimately read any order; the route's orders.view ability is the gate.
 *
 * The status filter is the admin's choice, never a baked-in scope, and an
 * unknown status is ignored rather than matching nothing.
 *
 * @extends SimpleTableSource<Order>
 */
class OrderAdminRepository extends SimpleTableSource
{
    use FiltersByDelivery;

    protected function model(): string
    {
        return Order::class;
    }

    protected function searchColumns(): array
    {
        return ['order_number', 'recipient_phone', 'recipient_name'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('placed_at')->orderByDesc('id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with(['slot', 'user']);

        $status = OrderStatus::tryFrom((string) $query->filter('status'));
        if ($status !== null) {
            $builder->where('status', $status);
        }

        $payment = PaymentStatus::tryFrom((string) $query->filter('payment'));
        if ($payment !== null) {
            $builder->where('payment_status', $payment);
        }

        $this->filterByDelivery($builder, $query);
    }
}
