<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use App\Support\Admin\UniqueName;
use Florex\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which category names are in use.
 *
 * "Red" may sit under both Roses and Lilies. A main category shares its name
 * with nothing: a sheet that says only "Red" would file a product in the main
 * category when the sub-category was meant.
 */
final class CategoryNames
{
    /**
     * The names a category under this parent may not take; null for a main one.
     */
    public static function under(?int $parentId): UniqueName
    {
        return new UniqueName(Category::class, 'name', $parentId === null ? null : fn (Builder $query) => $query
            ->where(fn (Builder $group) => $group->whereNull('parent_id')->orWhere('parent_id', $parentId)));
    }
}
