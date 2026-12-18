<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Repositories\Admin\HomeCategoryRepository;

/**
 * The category checkboxes of a homepage section form: every category, the
 * ticked ones first in their saved order, then the rest by name.
 *
 * Ticked = what the section shows on the home page now. A category grid
 * that chose none shows every menu category, so those come ticked, in menu
 * order. After a refused save the admin's own ticks win.
 */
final class CategoryChoices
{
    public function __construct(
        private readonly HomeCategoryRepository $categories,
        private readonly CategoryRepository $menu,
    ) {}

    /**
     * @param  array<string, mixed>  $config  the saved config
     * @param  array<int, mixed>|null  $old  the posted ids after a refused save, null otherwise
     * @return array{checked: array<int, int>, options: array<int, array{id: int, name: string, active: bool}>}
     */
    public function forForm(HomeSectionType $type, array $config, ?array $old): array
    {
        $checked = $old !== null
            ? array_values(array_unique(array_map('intval', array_filter($old, 'is_numeric'))))
            : $this->saved($type, $config);

        $all = $this->categories->all()->map(fn (Category $category): array => [
            'id' => (int) $category->id, 'name' => (string) $category->name, 'active' => (bool) $category->is_active,
        ])->keyBy('id');

        $first = array_values(array_filter(array_map(fn (int $id): ?array => $all->get($id), $checked)));

        return [
            'checked' => array_column($first, 'id'),
            'options' => [...$first, ...$all->except($checked)->values()->all()],
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<int, int>
     */
    private function saved(HomeSectionType $type, array $config): array
    {
        $ids = CategorySelection::fromConfig($config);

        if ($ids === [] && $type === HomeSectionType::CategoryGrid) {
            return $this->menu->menu()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        }

        return $ids;
    }
}
