<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Content\Models\MenuItem;
use Florex\Content\Repositories\Admin\MenuAdminRepository;

class MenuItemsTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Menu', 'Label', 'URL', 'Parent', 'Order', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('menu', 'Menu'),
            Column::make('label', 'Link')->sortable(),
            Column::make('url', 'Goes to')->sortable(),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(MenuAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.menu-item';
    }

    protected function filterOptions(): array
    {
        return [
            'menu' => ['label' => 'Menu', 'options' => app(MenuAdminRepository::class)->menus()
                ->mapWithKeys(fn ($menu): array => [(string) $menu->id => $menu->name])->all()],
            'status' => ['label' => 'Status', 'options' => ['active' => 'Shown', 'inactive' => 'Hidden']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No menu links yet. Add links to the header and the three footer columns.';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var MenuItem $row */
        return [$row->menu->location->value, $row->label, $row->url, $row->parent?->label, $row->sort_order,
            $row->is_active ? 'Active' : 'Inactive'];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
