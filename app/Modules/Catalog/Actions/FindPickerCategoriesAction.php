<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Admin\CategoryPickerRepository;

/**
 * The categories with these ids, in the order given, for an admin picker in
 * another module; an unknown id is dropped.
 */
class FindPickerCategoriesAction
{
    public function __construct(private readonly CategoryPickerRepository $categories) {}

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Category>
     */
    public function handle(array $ids): array
    {
        return $this->categories->findInOrder($ids);
    }
}
