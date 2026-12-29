<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin\Reports;

use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use App\Support\Dates;
use Florex\Orders\Enums\DeliveryOutcome;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Support\SaleRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Deliveries by day and slot, with how full the slot was, or by delivery person.
 *
 * Accepted orders, failed attempts and slot places are laid under each other as
 * lines of one shape and then added up once, so a person or slot that has only one
 * of them still gets its row. A rescheduled order counts on its new day; each
 * failed attempt stays on the day, slot and person it was made with.
 */
class DeliveriesReportRepository extends ReportSource
{
    public const string BY_SLOT = 'slot';

    public const string BY_PERSON = 'person';

    protected function rows(TableQuery $query): Builder
    {
        return $this->text($query, 'by') === self::BY_PERSON ? $this->byPerson($query) : $this->bySlot($query);
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return $this->text($query, 'by') === self::BY_PERSON
            ? ['planned_count' => 'desc']
            : ['delivery_day' => 'desc', 'start_time' => 'asc'];
    }

    protected function keyColumns(TableQuery $query): array
    {
        return $this->text($query, 'by') === self::BY_PERSON ? ['staff_id'] : ['delivery_day', 'slot_id'];
    }

    private function bySlot(TableQuery $query): Builder
    {
        $lines = $this->acceptedOrders($query)
            ->unionAll($this->failedAttempts($query))
            ->unionAll($this->slotPlaces($query));

        $work = $this->addedUp($lines, ['delivery_day', 'slot_id'])
            ->havingRaw('sum(planned) + sum(failed) + sum(taken) > 0');

        return DB::query()->fromSub($work, 'work')
            ->leftJoin('delivery_slots', 'delivery_slots.id', '=', 'work.slot_id')
            ->select('work.*', 'delivery_slots.label as slot_label', 'delivery_slots.start_time', 'delivery_slots.capacity')
            // For sorting only, as an average is.
            ->selectRaw('case when delivery_slots.capacity > 0 then work.taken_count * 100 / delivery_slots.capacity else 0 end as full_percent');
    }

    private function byPerson(TableQuery $query): Builder
    {
        $lines = $this->acceptedOrders($query)->unionAll($this->failedAttempts($query));

        return DB::query()->fromSub($this->addedUp($lines, ['staff_id']), 'work')
            ->leftJoin('delivery_staff', 'delivery_staff.id', '=', 'work.staff_id')
            ->select('work.*', 'delivery_staff.name as staff_name', 'delivery_staff.employee_code');
    }

    /**
     * @param  array<int, string>  $by
     */
    private function addedUp(Builder $lines, array $by): Builder
    {
        $work = DB::query()->fromSub($lines, 'work_lines')->groupBy($by)->select($by);

        foreach (['planned', 'delivered', 'still_open', 'late', 'failed', 'taken'] as $figure) {
            $work->selectRaw("sum({$figure}) as {$figure}_count");
        }

        return $work;
    }

    /**
     * One line per order FLOREX accepted. Delayed: its day is past and it is not
     * delivered, or it was delivered on a later day than planned.
     */
    private function acceptedOrders(TableQuery $query): Builder
    {
        $open = SaleRule::listed(OrderStatus::openDeliveryStatuses());
        $received = SaleRule::listed(OrderStatus::receivedStatuses());

        $orders = DB::table('orders')
            ->selectRaw('date(orders.delivery_date) as delivery_day, orders.delivery_slot_id as slot_id')
            ->selectRaw('coalesce(orders.delivery_staff_id, 0) as staff_id, 1 as planned')
            ->selectRaw("case when orders.status in ({$received}) then 1 else 0 end as delivered")
            ->selectRaw("case when orders.status in ({$open}) then 1 else 0 end as still_open")
            ->selectRaw(
                "case when orders.status in ({$open}) and date(orders.delivery_date) < ? then 1"
                ." when orders.status in ({$received}) and date(orders.delivered_at) > date(orders.delivery_date) then 1"
                .' else 0 end as late',
                [Dates::today()->format('Y-m-d')],
            )
            ->selectRaw('0 as failed, 0 as taken')
            ->whereRaw("orders.status in ({$open}, {$received})");

        $this->period($query)->within($orders, 'orders.delivery_date');

        return SaleRule::only($orders, $this->text($query, 'kind'));
    }

    private function failedAttempts(TableQuery $query): Builder
    {
        $attempts = DB::table('delivery_attempts')
            ->join('orders', 'orders.id', '=', 'delivery_attempts.order_id')
            ->selectRaw('date(delivery_attempts.delivery_date) as delivery_day, delivery_attempts.delivery_slot_id as slot_id')
            ->selectRaw('coalesce(delivery_attempts.delivery_staff_id, 0) as staff_id, 0 as planned')
            ->selectRaw('0 as delivered, 0 as still_open, 0 as late, 1 as failed, 0 as taken')
            ->where('delivery_attempts.outcome', DeliveryOutcome::Failed->value);

        $this->period($query)->within($attempts, 'delivery_attempts.delivery_date');

        return SaleRule::only($attempts, $this->text($query, 'kind'));
    }

    /**
     * The places taken in each slot, from the counter that checkout uses. It does
     * not know test orders from real ones: both fill a slot.
     */
    private function slotPlaces(TableQuery $query): Builder
    {
        $places = DB::table('slot_bookings')
            ->selectRaw('date(slot_bookings.date) as delivery_day, slot_bookings.delivery_slot_id as slot_id')
            ->selectRaw('0 as staff_id, 0 as planned, 0 as delivered, 0 as still_open, 0 as late, 0 as failed')
            ->selectRaw('slot_bookings.booked_count as taken');

        return $this->period($query)->within($places, 'slot_bookings.date');
    }
}
