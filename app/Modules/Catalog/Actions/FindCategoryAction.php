<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;

/**
 * A slug to Category lookup, for resolving `?category=roses` into the Category
 * that ListProductsAction expands to its descendants.
 *
 * Null for a missing or inactive category rather than throwing.
 */
class FindCategoryAction
{
    public function __construct(private readonly CategoryRepository $categories) {}

    public function handle(string $slug): ?Category
    {
        return $this->categories->findBySlug($slug);
    }
}
