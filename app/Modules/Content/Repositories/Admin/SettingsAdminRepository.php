<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\Setting;
use Florex\Content\Support\BusinessAddress;
use Florex\Content\Support\SettingLabels;
use Florex\Content\Support\SettingVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Settings as rows to edit. Keys are a contract with the code that reads
 * them, so the panel edits values only - it never adds or renames a key.
 *
 * What SettingVisibility hides is left out of every list here: those values
 * keep working, the admin simply does not see them.
 *
 * @extends SimpleTableSource<Setting>
 */
class SettingsAdminRepository extends SimpleTableSource
{
    /**
     * Company profile reads top to bottom: who the shop is, how to reach it,
     * then where it is in the standard address order. A partly shown group is
     * in SettingVisibility's order. Other keys follow by key.
     */
    private const array FORM_ORDER = [
        'brand.name', 'brand.tagline', 'brand.logo', 'brand.favicon', 'brand.footer_blurb', 'brand.copyright',
        'contact.phone', 'contact.email', 'contact.whatsapp',
    ];

    /**
     * @return array<string, string> group => its name on screen: Company profile, then by name
     */
    public function groups(): array
    {
        return SettingVisibility::limit(Setting::query())->distinct()->pluck('group', 'group')
            ->map(fn (string $group): string => SettingLabels::group($group))
            ->sortBy(fn (string $label, string $group): array => [$group !== 'brand', $label])
            ->all();
    }

    /**
     * @return Collection<int, Setting>
     */
    public function forGroup(string $group): Collection
    {
        $order = array_flip([...self::FORM_ORDER, ...array_values(BusinessAddress::SETTINGS), ...SettingVisibility::PARTLY_SHOWN[$group] ?? []]);

        return SettingVisibility::limit(Setting::query())->where('group', $group)->orderBy('key')->get()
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
     * A setting the admin can reach.
     */
    public function visibleByKey(string $key): ?Setting
    {
        return SettingVisibility::limit(Setting::query())->where('key', $key)->first();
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
        SettingVisibility::limit($builder);

        if ($query->filter('group') !== null) {
            $builder->where('group', (string) $query->filter('group'));
        }
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('group')->orderBy('key');
    }
}
