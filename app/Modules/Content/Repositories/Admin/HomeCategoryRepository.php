<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use Florex\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Collection;

/**
 * Categories for the homepage section form's checkboxes - every one, on or
 * off, so a switched-off category the section still names is shown (tagged
 * "Off") rather than silently dropped on the next save.
 */
class HomeCategoryRepository
{
    /**
     * @return Collection<int, Category>
     */
    public function all(): Collection
    {
        return Category::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'is_active']);
    }
}
