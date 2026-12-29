<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\ReportTable;
use App\Support\Dates;
use Florex\Admin\Enums\AdminAbility;
use Florex\Orders\Repositories\Admin\Reports\DeliveriesReportRepository;
use Florex\Orders\Support\SaleRule;

/**
 * How full the slots were, what each delivery person had, and what was delivered,
 * failed or late. No money.
 */
class DeliveriesReport extends ReportTable
{
    private const array BY = [
        DeliveriesReportRepository::BY_SLOT => 'Day and slot',
        DeliveriesReportRepository::BY_PERSON => 'Delivery person',
    ];

    protected function ability(): AdminAbility
    {
        return AdminAbility::ManageDelivery;
    }

    protected function basis(): string
    {
        $kind = $this->chosen('kind', SaleRule::kinds()) === SaleRule::TEST ? 'Test orders only.' : 'Test orders are left out.';

        return "By delivery date. Orders are the ones FLOREX accepted and did not cancel. {$kind} Late means not delivered "
            .'by the end of its day, or delivered on a later day.'
            .($this->bySlot() ? ' Places taken count every order in the slot, unpaid and test ones too, against today\'s capacity.' : '');
    }

    protected function columns(): array
    {
        return [
            ...($this->bySlot() ? [
                Column::make('delivery_day', 'Delivery day')->sortable(),
                Column::make('slot_label', 'Slot')->sortable('start_time'),
                Column::make('taken_count', 'Places taken')->sortable()->numeric(),
                Column::make('capacity', 'Capacity')->sortable()->numeric(),
                Column::make('full_percent', 'Full')->sortable()->numeric(),
            ] : [
                Column::make('staff_name', 'Delivery person')->sortable(),
            ]),
            Column::make('planned_count', 'Orders')->sortable()->numeric(),
            Column::make('delivered_count', 'Delivered')->sortable()->numeric(),
            Column::make('still_open_count', 'Still to deliver')->sortable()->numeric(),
            Column::make('late_count', 'Late')->sortable()->numeric(),
            Column::make('failed_count', 'Failed attempts')->sortable()->numeric(),
            Column::make('success', 'Success')->numeric(),
        ];
    }

    protected function source(): DeliveriesReportRepository
    {
        return app(DeliveriesReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'by' => ['label' => 'Show by', 'required' => true, 'options' => self::BY],
            'kind' => ['label' => 'Orders', 'required' => true, 'options' => SaleRule::kinds()],
        ];
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), [
            'planned_count', 'delivered_count', 'still_open_count', 'late_count', 'failed_count',
        ]);

        return [
            'Orders' => $sum['planned_count'],
            'Delivered' => $sum['delivered_count'],
            'Still to deliver' => $sum['still_open_count'],
            'Late' => $sum['late_count'],
            'Failed attempts' => $sum['failed_count'],
            'Success' => self::percent($sum['delivered_count'], $sum['delivered_count'] + $sum['failed_count']) ?? '—',
        ];
    }

    protected function cells(object $row): array
    {
        $delivered = (int) $row->delivered_count;
        $failed = (int) $row->failed_count;

        return [
            ...($this->bySlot() ? [
                'delivery_day' => Dates::date($row->delivery_day),
                'slot_label' => $row->slot_label,
                'taken_count' => (int) $row->taken_count,
                'capacity' => $row->capacity === null ? null : (int) $row->capacity,
                'full_percent' => self::percent((int) $row->taken_count, (int) $row->capacity),
            ] : [
                'staff_name' => $row->staff_name === null ? 'Nobody yet' : "{$row->staff_name} ({$row->employee_code})",
            ]),
            'planned_count' => (int) $row->planned_count,
            'delivered_count' => $delivered,
            'still_open_count' => (int) $row->still_open_count,
            'late_count' => (int) $row->late_count,
            'failed_count' => $failed,
            // Of the attempts made, how many ended in a delivery.
            'success' => self::percent($delivered, $delivered + $failed),
        ];
    }

    private static function percent(int $part, int $whole): ?string
    {
        return $whole > 0 ? intdiv(200 * $part + $whole, 2 * $whole).'%' : null;
    }

    private function bySlot(): bool
    {
        return $this->chosen('by', self::BY) === DeliveriesReportRepository::BY_SLOT;
    }
}
