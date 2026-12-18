<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\UniqueName;
use Closure;
use Florex\Catalog\Models\Category;
use Illuminate\Support\Str;

/**
 * The category a product row means: a category name, matched ignoring case.
 *
 * Sheets exported while sub-categories existed say "Roses / Red". Those
 * products were moved into the main category, so a name that matches nothing
 * as a whole is read as its part before the first slash - "Roses".
 */
class ProductCategoryResolver
{
    public function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->find((string) $value) === null) {
                $fail('That category does not exist. Add it under Categories first.');
            }
        };
    }

    /**
     * The id of the category the cell names. Only called after rule() passed.
     */
    public function resolve(string $name): int
    {
        return (int) $this->find($name)?->id;
    }

    private function find(string $name): ?Category
    {
        $names = new UniqueName(Category::class);
        $name = Str::squish($name);
        $match = $names->find($name);

        if ($match === null && str_contains($name, '/')) {
            $match = $names->find(Str::before($name, '/'));
        }

        return $match instanceof Category ? $match : null;
    }
}
