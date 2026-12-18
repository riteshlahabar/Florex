<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Admin\CategoryPickerRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * Categories matching a typed name, for an admin picker in another module
 * (the offer form). Other modules reach the picker query through this Action,
 * never the repository.
 */
class SearchPickerCategoriesAction
{
    public function __construct(private readonly CategoryPickerRepository $categories) {}

    /**
     * @return Collection<int, Category>
     */
    public function handle(string $term, int $limit): Collection
    {
        return $this->categories->search($term, $limit);
    }
}
