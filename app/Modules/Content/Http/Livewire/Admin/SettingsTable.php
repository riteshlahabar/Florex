<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;

class SettingsTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Key', 'Group', 'Type', 'Value (money in paise)'];

    protected function columns(): array
    {
        return [
            Column::make('key', 'Setting')->sortable(),
            Column::make('group', 'Group')->sortable(),
            Column::make('value', 'Value'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(SettingsAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.content.rows.setting';
    }

    protected function filterOptions(): array
    {
        return ['group' => ['label' => 'Group', 'options' => app(SettingsAdminRepository::class)->groups()]];
    }

    protected function emptyMessage(): string
    {
        return 'No settings found. Settings are created by the installer\'s seeders, not here.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search settings';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Setting $row */
        return [$row->key, $row->group, $row->type->value, $row->displayValue()];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
