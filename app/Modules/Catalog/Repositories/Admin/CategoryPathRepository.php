<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use Florex\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Where each category sits under its parent, for the product form, list and
 * import. One query reads the whole (small) table.
 */
class CategoryPathRepository
{
    /**
     * Every category by id, in name order, with its parent already set.
     *
     * @return Collection<int, Category>
     */
    public function all(): Collection
    {
        $categories = Category::query()
            ->select(['id', 'parent_id', 'name', 'is_active'])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        return $categories->each(fn (Category $category) => $category
            ->setRelation('parent', $categories->get($category->parent_id)));
    }

    /**
     * The categories a name means: the one under that parent, otherwise the
     * main one. Without a parent, a sub-category is found too.
     *
     * @return Collection<int, Category>
     */
    public function named(string $name, ?string $parent): Collection
    {
        $same = $this->all()->filter(fn (Category $category): bool => $this->isCalled($category, $name));
        $under = $parent === null ? $same->take(0) : $same->filter(fn (Category $category): bool => $this->isCalled($category->parent, $parent));
        $main = $same->whereNull('parent_id');

        return match (true) {
            $under->isNotEmpty() => $under,
            $main->isNotEmpty() || $parent !== null => $main,
            default => $same,
        };
    }

    private function isCalled(?Category $category, string $name): bool
    {
        return $category !== null && Str::lower(trim($category->name)) === Str::lower(trim($name));
    }

    /**
     * The two dropdowns of the product form. Only a sub-category a product can
     * use is listed: one with sub-categories of its own is left out.
     *
     * @return array{categories: array<int, string>, subCategories: array<int, array{parent: int, label: string}>}
     */
    public function productOptions(): array
    {
        $all = $this->all();
        $parentIds = $all->pluck('parent_id')->filter()->all();
        $options = ['categories' => [], 'subCategories' => []];

        foreach ($all as $category) {
            $off = $category->is_active ? '' : ' (off)';

            if ($category->parent === null) {
                $options['categories'][$category->id] = $category->name.$off;
            } elseif (! in_array($category->id, $parentIds, true)) {
                $root = $category->root();
                $options['subCategories'][$category->id] = [
                    'parent' => $root->id,
                    // The main category is in the other dropdown already.
                    'label' => substr($category->fullName(), strlen($root->name.Category::PATH_SEPARATOR)).$off,
                ];
            }
        }

        return $options;
    }

    /**
     * `id => "Roses / Red Roses"`, a parent before its own sub-categories.
     *
     * @return array<int, string>
     */
    public function fullNames(): array
    {
        return $this->all()->map(fn (Category $category): string => $category->fullName())->sort()->all();
    }

    /**
     * The category and everything under it, active or not.
     *
     * @return array<int, int>
     */
    public function idsWithin(int $id): array
    {
        return $this->all()
            ->filter(fn (Category $category): bool => $category->isWithin($id))
            ->modelKeys();
    }
}
