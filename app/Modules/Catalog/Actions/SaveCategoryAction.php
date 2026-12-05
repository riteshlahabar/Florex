<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;

/**
 * Adds or edits a category.
 *
 * The cache invalidation is why this is an Action. `CategoryRepository::menuTree()`
 * is read on **every single page render** of the storefront and cached under one
 * key, so a category added, renamed or hidden in admin would not change the shop
 * navigation until something else cleared it - the admin's edit would appear to
 * do nothing at all.
 *
 * Deliberately a blanket forget of that one key, never a cache flush: the same
 * store holds the colour filter, the settings and the home sections.
 */
class SaveCategoryAction
{
    public function __construct(private readonly CategoryRepository $categories) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(?Category $category, array $attributes): Category
    {
        $category ??= new Category;

        $category->fill($attributes)->save();

        $this->categories->forget();

        return $category->refresh();
    }
}
