<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Address\AddressFormat;
use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Delivery\Repositories\DeliveryStaffRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\Admin\DeliveryPlanRepository;
use Florex\Orders\Support\OrderStatusLabel;

/**
 * Deliveries to plan and assign, grouped by date, slot and PIN code. Export
 * only, as All orders: an imported row would be an order nobody paid for.
 */
class DeliveriesTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('select', 'Select'),
            Column::make('order_number', 'Order')->sortable(),
            Column::make('delivery_date', 'Delivery')->sortable(),
            Column::make('recipient_name', 'Recipient')->sortable(),
            Column::make('pincode', 'PIN code')->sortable(),
            Column::make('status', 'Status')->sortable(),
            Column::make('person', 'Delivery person'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(DeliveryPlanRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.orders.rows.delivery';
    }

    protected function filterOptions(): array
    {
        $statuses = [];
        foreach (DeliveryPlanRepository::statuses() as $status) {
            $statuses[$status->value] = OrderStatusLabel::for($status);
        }

        return [
            'delivery_from' => ['label' => 'Delivery from', 'type' => 'date'],
            'delivery_to' => ['label' => 'Delivery to', 'type' => 'date'],
            'slot' => ['label' => 'Delivery slot', 'options' => app(SlotRepository::class)->allLabels()],
            'pincode' => ['label' => 'PIN code', 'type' => 'pincode'],
            'status' => ['label' => 'Status', 'options' => $statuses],
            'person' => [
                'label' => 'Delivery person',
                'options' => [DeliveryPlanRepository::UNASSIGNED => 'Not assigned'] + app(DeliveryStaffRepository::class)->allLabels(),
            ],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'Nothing to deliver. Confirmed orders appear here until they are delivered.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Order number, phone, recipient or area';
    }

    protected function exportHeadings(): array
    {
        return [
            'Delivery date', 'Slot', 'Order', 'Recipient', 'Recipient phone',
            ...array_values(AddressFormat::LABELS), 'Instructions', 'Status', 'Delivery person',
        ];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Order $row */
        return [
            Dates::date($row->delivery_date),
            $row->slot?->label,
            $row->order_number,
            $row->recipient_name,
            $row->recipient_phone,
            ...AddressFormat::values($row),
            $row->special_instructions,
            OrderStatusLabel::for($row->status),
            $row->deliveryStaff?->label(),
        ];
    }
}
