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
 * The groups in SettingLabels::HIDDEN are left out of every list here: their
 * values keep working, the admin simply does not see them.
 *
 * @extends SimpleTableSource<Setting>
 */
class SettingsAdminRepository extends SimpleTableSource
{
    /**
     * Company profile reads top to bottom: who the shop is, how to reach it,
     * then where it is in the standard address order. Other keys follow by key.
     */
    private const array FORM_ORDER = [
        'brand.name', 'brand.tagline', 'brand.logo', 'brand.favicon', 'brand.footer_blurb', 'brand.copyright',
        'contact.phone', 'contact.email', 'contact.whatsapp',
    ];

    /**
     * @return array<string, string> group => its name on screen, by name
     */
    public function groups(): array
    {
        return Setting::query()->whereNotIn('group', SettingLabels::HIDDEN)->distinct()->pluck('group', 'group')
            ->map(fn (string $group): string => SettingLabels::group($group))
            ->sort()
            ->all();
    }

    /**
     * @return Collection<int, Setting>
     */
    public function forGroup(string $group): Collection
    {
        $order = array_flip([...self::FORM_ORDER, ...array_values(BusinessAddress::SETTINGS)]);

        return Setting::query()->where('group', $group)->orderBy('key')->get()
            ->sortBy(fn (Setting $setting): int => $order[$setting->key] ?? count($order))
            ->values();
    }

    /**
     * @return Collection<string, Setting> keyed by key
     */
    public function byKeys(array $keys): Collection
    {
        return Setting::query()->whereIn('key', $keys)->get()->keyBy('key');
    }

    /**
     * A setting the admin can reach: not in a hidden group.
     */
    public function visibleByKey(string $key): ?Setting
    {
        return Setting::query()->where('key', $key)->whereNotIn('group', SettingLabels::HIDDEN)->first();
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
        $builder->whereNotIn('group', SettingLabels::HIDDEN);

        if ($query->filter('group') !== null) {
            $builder->where('group', (string) $query->filter('group'));
        }
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('group')->orderBy('key');
    }
}
