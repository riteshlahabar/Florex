<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Address\AddressFormat;
use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\Admin\OrderAdminRepository;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\OrderStatusLabel;

/**
 * The full orders list. Export only: an imported order would be a sale
 * nobody paid for.
 */
class OrdersTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('order_number', 'Order')->sortable(),
            Column::make('placed_at', 'Placed')->sortable(),
            Column::make('delivery_date', 'Delivery')->sortable(),
            Column::make('recipient_name', 'Recipient')->sortable(),
            Column::make('total_paise', 'Total')->sortable()->numeric(),
            Column::make('status', 'Status')->sortable(),
            Column::make('payment_status', 'Payment status')->sortable(),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(OrderAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.orders.rows.order';
    }

    protected function filterOptions(): array
    {
        $statuses = [];
        foreach (OrderStatus::cases() as $status) {
            $statuses[$status->value] = self::label($status);
        }

        $payments = [];
        foreach (PaymentStatus::cases() as $payment) {
            $payments[$payment->value] = $payment->label();
        }

        return [
            'status' => ['label' => 'Status', 'options' => $statuses],
            'payment' => ['label' => 'Payment status', 'options' => $payments],
            'delivery' => ['label' => 'Delivery date', 'options' => $this->deliveryDates()],
        ];
    }

    /**
     * The next fortnight (IST), plus whatever date the calendar linked to, so
     * the active filter is always visible and clearable.
     *
     * @return array<string, string>
     */
    private function deliveryDates(): array
    {
        $dates = [];
        $selected = (string) ($this->filters['delivery'] ?? '');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected) === 1) {
            $dates[$selected] = (string) Dates::date($selected);
        }

        for ($day = Dates::today(), $i = 0; $i < 14; $i++, $day = $day->addDay()) {
            $dates[$day->format('Y-m-d')] = (string) Dates::date($day);
        }

        ksort($dates);

        return $dates;
    }

    protected function emptyMessage(): string
    {
        return 'No orders yet. Orders appear here the moment a customer pays.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Order number, phone or recipient';
    }

    protected function exportHeadings(): array
    {
        return [
            'Order', 'Placed', 'Delivery date', 'Slot', 'Recipient', 'Recipient phone',
            ...array_values(AddressFormat::LABELS), 'Customer phone', 'Subtotal (INR)', 'Discount (INR)', 'Delivery (INR)', 'Total (INR)', 'Status', 'Payment status', 'Payment method',
        ];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Order $row */
        return [
            $row->order_number,
            Dates::dateTime($row->placed_at),
            Dates::date($row->delivery_date),
            $row->slot?->label,
            $row->recipient_name,
            $row->recipient_phone,
            ...AddressFormat::values($row),
            $row->user?->phone,
            $row->subtotal_paise->rupees(),
            $row->discount_paise->rupees(),
            $row->delivery_charge_paise->rupees(),
            $row->total_paise->rupees(),
            OrderAwaitsPayment::label($row),
            $row->payment_status->label(),
            $row->payment_method->label(),
        ];
    }

    public static function label(OrderStatus $status): string
    {
        return OrderStatusLabel::for($status);
    }
}
