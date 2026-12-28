<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\StockMovement;
use Florex\Catalog\Repositories\StockMovementRepository;
use Livewire\Attributes\Locked;

/**
 * One variant's stock history, to read and export. It has no Action column: no
 * line can be edited, deleted or imported.
 */
class StockMovementsTable extends DataTable
{
    #[Locked]
    public int $variantId = 0;

    protected function columns(): array
    {
        return [
            Column::make('created_at', 'When')->sortable(),
            Column::make('type', 'Type')->sortable(),
            Column::make('stock_change', 'Stock change')->sortable()->numeric(),
            Column::make('stock_after', 'In stock after')->numeric(),
            Column::make('reserved_change', 'Reserved change')->sortable()->numeric(),
            Column::make('reserved_after', 'Reserved after')->numeric(),
            Column::make('order_number', 'Order')->sortable(),
            Column::make('reason', 'Reason'),
            Column::make('admin_name', 'By')->sortable(),
        ];
    }

    protected function source(): TableSource
    {
        return app(StockMovementRepository::class)->forVariant($this->variantId);
    }

    protected function rowView(): string
    {
        return 'admin.catalog.stock.rows.movement';
    }

    protected function filterOptions(): array
    {
        return [
            'type' => ['label' => 'Type', 'options' => StockMovementType::options()],
            'from' => ['label' => 'From', 'type' => 'date'],
            'to' => ['label' => 'To', 'type' => 'date'],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No stock changes yet. Stock added or taken out by staff, and by orders, is listed here.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Order, reason or remarks';
    }

    protected function exportHeadings(): array
    {
        return [
            'When', 'SKU', 'Type', 'Stock change', 'In stock after', 'Reserved change', 'Reserved after',
            'Order', 'Reason', 'Remarks', 'By',
        ];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var StockMovement $row */
        return [
            Dates::dateTime($row->created_at),
            $row->sku,
            $row->type->label(),
            $row->stock_change,
            $row->stock_after,
            $row->reserved_change,
            $row->reserved_after,
            $row->order_number,
            $row->reason,
            $row->remarks,
            $row->admin_name ?? 'System',
        ];
    }
}
