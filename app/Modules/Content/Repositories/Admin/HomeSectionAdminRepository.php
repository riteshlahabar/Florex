<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\HomeSection;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends SimpleTableSource<HomeSection>
 */
class HomeSectionAdminRepository extends SimpleTableSource
{
    public function findByTypeAndTitle(string $type, ?string $title): ?HomeSection
    {
        return HomeSection::query()->where('type', $type)->where('title', $title)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?HomeSection $section, array $attributes): HomeSection
    {
        $section ??= new HomeSection;
        $section->fill($attributes)->save();

        return $section->refresh();
    }

    protected function model(): string
    {
        return HomeSection::class;
    }

    protected function searchColumns(): array
    {
        return ['title', 'subtitle'];
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        if ($query->filter('type') !== null) {
            $builder->where('type', (string) $query->filter('type'));
        }
    }
}
