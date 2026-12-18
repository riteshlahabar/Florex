<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Florex\Catalog\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Names for a flat list of categories: "Red", or "Roses / Red" when the list
 * holds another "Red".
 */
final class CategoryLabels
{
    /**
     * @param  Collection<int, Category>  $categories  with `parent` loaded
     * @return array<int, string> keyed by category id
     */
    public static function for(Collection $categories): array
    {
        $uses = $categories->countBy(fn (Category $category): string => Str::lower($category->name));

        return $categories->mapWithKeys(fn (Category $category): array => [
            $category->id => $uses[Str::lower($category->name)] > 1 ? $category->fullName() : $category->name,
        ])->all();
    }
}
