<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\HomeSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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

    /**
     * The order a new section takes: after every other one.
     */
    public function nextOrder(): int
    {
        $last = HomeSection::query()->max('sort_order');

        return $last === null ? 0 : (int) $last + 1;
    }

    /**
     * Every section in homepage order, for moving one up or down.
     *
     * @return Collection<int, HomeSection>
     */
    public function allOrdered(): Collection
    {
        return HomeSection::query()->orderBy('sort_order')->orderBy('id')->get();
    }

    public function setOrder(HomeSection $section, int $order): void
    {
        if ($section->sort_order !== $order) {
            $section->forceFill(['sort_order' => $order])->save();
        }
    }

    public function delete(HomeSection $section): void
    {
        $section->delete();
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
