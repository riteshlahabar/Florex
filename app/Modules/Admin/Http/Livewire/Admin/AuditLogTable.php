<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Admin\Enums\AuditType;
use Florex\Admin\Models\AuditLog;
use Florex\Admin\Repositories\AuditLogRepository;

/**
 * The change log, to read and export. It has no Action column: no line can be
 * edited, deleted or imported.
 */
class AuditLogTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('created_at', 'When')->sortable(),
            Column::make('admin_name', 'By')->sortable(),
            Column::make('type', 'Type')->sortable(),
            Column::make('record', 'Record')->sortable(),
            Column::make('field', 'Field')->sortable(),
            Column::make('old_value', 'Old value'),
            Column::make('new_value', 'New value'),
        ];
    }

    protected function source(): TableSource
    {
        return app(AuditLogRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.system.rows.change';
    }

    protected function filterOptions(): array
    {
        return [
            'type' => ['label' => 'Type', 'options' => AuditType::options()],
            'staff' => ['label' => 'Changed by', 'options' => app(AuditLogRepository::class)->staffOptions()],
            'from' => ['label' => 'From', 'type' => 'date'],
            'to' => ['label' => 'To', 'type' => 'date'],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No changes yet. Price, stock, settings, admin user and customer account changes made by staff are listed here.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Record or field';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var AuditLog $row */
        return [
            Dates::dateTime($row->created_at),
            $row->admin_name ?? AuditLogRepository::SERVER_LABEL,
            $row->type->label(),
            $row->record,
            $row->field,
            $row->old_value,
            $row->new_value,
        ];
    }
}
