<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use App\Support\Dates;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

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

        $from = $this->date($query, 'delivery_from');
        if ($from !== null) {
            $builder->whereDate('delivery_date', '>=', $from);
        }

        $to = $this->date($query, 'delivery_to');
        if ($to !== null) {
            $builder->whereDate('delivery_date', '<=', $to);
        }

        $slot = $this->digits($query, 'slot');
        if ($slot !== null) {
            $builder->where('delivery_slot_id', (int) $slot);
        }

        // Half-typed is ignored, so the list does not empty while typing.
        $pincode = $this->digits($query, 'pincode');
        if ($pincode !== null && strlen($pincode) === 6) {
            $builder->where('pincode', $pincode);
        }
    }

    /**
     * A dd-mm-yyyy filter as yyyy-mm-dd; null while half-typed or not a date.
     */
    private function date(TableQuery $query, string $key): ?string
    {
        $typed = $query->filter($key);

        try {
            return is_string($typed) ? Dates::parseDate(trim($typed))->format('Y-m-d') : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function digits(TableQuery $query, string $key): ?string
    {
        $typed = $query->filter($key);
        $typed = is_scalar($typed) ? trim((string) $typed) : '';

        return ctype_digit($typed) ? $typed : null;
    }
}
