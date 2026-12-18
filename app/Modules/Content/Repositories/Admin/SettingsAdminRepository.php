<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\Setting;
use Florex\Content\Support\BusinessAddress;
use Florex\Content\Support\SettingLabels;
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
     * @return array<string, string> group => its name on screen
     */
    public function groups(): array
    {
        return Setting::query()->distinct()->pluck('group', 'group')
            ->map(fn (string $group): string => SettingLabels::group($group))
            ->sort()
            ->all();
    }

    /**
     * By key, except that the shop's own address comes first and in the
     * standard order.
     *
     * @return Collection<int, Setting>
     */
    public function forGroup(string $group): Collection
    {
        $address = array_flip(array_values(BusinessAddress::SETTINGS));

        return Setting::query()->where('group', $group)->orderBy('key')->get()
            ->sortBy(fn (Setting $setting): int => $address[$setting->key] ?? count($address))
            ->values();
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

    protected function extendSearch(Builder $match, string $term): void
    {
        $match->orWhereIn('key', SettingLabels::keysMatching($term));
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
