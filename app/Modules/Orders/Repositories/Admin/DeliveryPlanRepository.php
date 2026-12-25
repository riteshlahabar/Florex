<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * The deliveries screen: accepted orders in the order they are planned - by
 * delivery date, then slot, then PIN code. Shows what is still to be delivered,
 * overdue days too, unless a status is chosen.
 *
 * @extends SimpleTableSource<Order>
 */
class DeliveryPlanRepository extends SimpleTableSource
{
    use FiltersByDelivery;

    /** The person filter's value for an order nobody has. */
    public const string UNASSIGNED = 'none';

    /**
     * What the status filter offers: the open steps, and what was delivered.
     *
     * @return array<int, OrderStatus>
     */
    public static function statuses(): array
    {
        return [...OrderStatus::openDeliveryStatuses(), OrderStatus::Delivered];
    }

    protected function model(): string
    {
        return Order::class;
    }

    protected function searchColumns(): array
    {
        return ['order_number', 'recipient_phone', 'recipient_name', 'area'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('delivery_date')
            ->orderBy(DeliverySlot::query()->select('start_time')->whereColumn('delivery_slots.id', 'orders.delivery_slot_id'))
            ->orderBy('delivery_slot_id')
            ->orderBy('pincode');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with(['slot', 'deliveryStaff']);

        $status = OrderStatus::tryFrom((string) $query->filter('status'));
        $builder->whereIn('status', in_array($status, self::statuses(), true)
            ? [$status]
            : OrderStatus::openDeliveryStatuses());

        $this->filterByDelivery($builder, $query);

        if ($query->filter('person') === self::UNASSIGNED) {
            $builder->whereNull('delivery_staff_id');
        } elseif (($person = $this->digits($query, 'person')) !== null) {
            $builder->where('delivery_staff_id', (int) $person);
        }
    }

    /**
     * In chunks, unlike a cursor, so an export loads slots and people together.
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->lazy();
    }
}
