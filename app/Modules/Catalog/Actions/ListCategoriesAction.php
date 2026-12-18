<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The menu categories, for the storefront nav, the home category grid and the API.
 */
class ListCategoriesAction
{
    public function __construct(private readonly CategoryRepository $categories) {}

    /**
     * @return Collection<int, Category>
     */
    public function handle(): Collection
    {
        return $this->categories->menu();
    }
}
