<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use Closure;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\CategoryPathRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The category a product row means.
 *
 * "Roses / Red Roses" is exact. A plain "Red Roses" works while only one
 * category has that name; two are refused rather than guessed between. A
 * product already in the named category, or in a sub-category of it, stays
 * where it is, so an older file cannot undo a product's sub-category.
 */
class ProductCategoryResolver
{
    /** @var Collection<int, Category>|null */
    private ?Collection $all = null;

    public function __construct(private readonly CategoryPathRepository $paths) {}

    public function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->matches((string) $value)->isEmpty()) {
                $fail('That category does not exist. Add it under Categories first.');
            }
        };
    }

    /**
     * @throws ValidationException
     */
    public function resolve(string $name, ?Product $product): int
    {
        $matches = $this->matches($name);
        $current = $product === null ? null : $this->all()->get($product->category_id);

        if ($current !== null && $matches->contains(fn (Category $match): bool => $current->isWithin($match->id))) {
            return $current->id;
        }

        if ($matches->count() > 1) {
            $this->refuse("More than one category is called \"{$name}\". Write it as "
                .$matches->map(fn (Category $match): string => "\"{$match->fullName()}\"")->implode(' or ').'.');
        }

        $category = $matches->firstOrFail();

        if ($this->all()->contains('parent_id', $category->id)) {
            $this->refuse("\"{$category->fullName()}\" has sub-categories. Write one of them, "
                ."for example \"{$this->all()->firstWhere('parent_id', $category->id)?->fullName()}\".");
        }

        return $category->id;
    }

    /**
     * Full names first; plain names only when no full name matches.
     *
     * @return Collection<int, Category>
     */
    private function matches(string $name): Collection
    {
        $wanted = $this->normalise($name);
        $exact = $this->all()->filter(fn (Category $category): bool => $this->normalise($category->fullName()) === $wanted);

        return $exact->isNotEmpty()
            ? $exact
            : $this->all()->filter(fn (Category $category): bool => $this->normalise($category->name) === $wanted);
    }

    /**
     * Case and the spacing round the slash do not matter.
     */
    private function normalise(string $name): string
    {
        return Str::lower((string) preg_replace('/\s*\/\s*/', '/', Str::squish($name)));
    }

    /**
     * @return Collection<int, Category>
     */
    private function all(): Collection
    {
        return $this->all ??= $this->paths->all();
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
