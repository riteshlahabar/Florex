<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use Florex\Orders\Repositories\Admin\ConfirmationQueueRepository;

/**
 * The confirmation queue (rule 5): the orders list narrowed to what needs a
 * decision, with the decision in each row. Search and export are OrdersTable's.
 */
class ConfirmationQueueTable extends OrdersTable
{
    protected function columns(): array
    {
        return [
            Column::make('order_number', 'Order')->sortable(),
            Column::make('placed_at', 'Placed')->sortable(),
            Column::make('delivery_date', 'Delivery')->sortable(),
            Column::make('recipient_name', 'Recipient')->sortable(),
            Column::make('total_paise', 'Total')->sortable()->numeric(),
            Column::make('decision', 'Decision'),
        ];
    }

    protected function source(): TableSource
    {
        return app(ConfirmationQueueRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.orders.rows.queued-order';
    }

    protected function filterOptions(): array
    {
        return [];
    }

    protected function emptyMessage(): string
    {
        return 'Nothing waiting. Every paid order has been accepted or turned down.';
    }
}
