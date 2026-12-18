<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Database\LikeSearch;
use Florex\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Categories for an admin picker (the offer form's category dropdown), active
 * or not, searched by name.
 */
class CategoryPickerRepository
{
    /**
     * @return Collection<int, Category>
     */
    public function search(string $term, int $limit): Collection
    {
        $term = trim($term);

        return Category::query()
            ->select(['id', 'name', 'is_active'])
            ->when($term !== '', fn (Builder $builder) => LikeSearch::where($builder, 'name', $term))
            ->orderBy('name')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * The categories with these ids, in the order given; an unknown id is dropped.
     *
     * @param  array<int, int>  $ids
     * @return array<int, Category>
     */
    public function findInOrder(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $found = Category::query()->whereKey($ids)->get(['id', 'name', 'is_active'])->keyBy('id');

        return array_values(array_filter(array_map(fn (int $id): ?Category => $found->get($id), $ids)));
    }

    /**
     * A category a button can link to, by id or by its page slug.
     */
    public function forLink(?int $id, ?string $slug = null): ?Category
    {
        return Category::query()
            ->when($id !== null, fn (Builder $builder) => $builder->whereKey($id), fn (Builder $builder) => $builder->where('slug', (string) $slug))
            ->first(['id', 'name', 'slug', 'is_active']);
    }
}
