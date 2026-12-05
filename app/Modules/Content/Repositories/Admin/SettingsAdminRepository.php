<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Settings as rows to edit. Keys are a contract with the code that reads
 * them, so the panel edits values only - it never adds or renames a key.
 *
 * @extends SimpleTableSource<Setting>
 */
class SettingsAdminRepository extends SimpleTableSource
{
    /**
     * @return array<string, string>
     */
    public function groups(): array
    {
        return Setting::query()->distinct()->orderBy('group')->pluck('group', 'group')->all();
    }

    /**
     * @return Collection<int, Setting>
     */
    public function forGroup(string $group): Collection
    {
        return Setting::query()->where('group', $group)->orderBy('key')->get();
    }

    /**
     * @return Collection<string, Setting> keyed by key
     */
    public function byKeys(array $keys): Collection
    {
        return Setting::query()->whereIn('key', $keys)->get()->keyBy('key');
    }

    public function updateValue(Setting $setting, ?string $value): void
    {
        $setting->update(['value' => $value]);
    }

    protected function model(): string
    {
        return Setting::class;
    }

    protected function searchColumns(): array
    {
        return ['key', 'value'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        if ($query->filter('group') !== null) {
            $builder->where('group', (string) $query->filter('group'));
        }
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('group')->orderBy('key');
    }
}
