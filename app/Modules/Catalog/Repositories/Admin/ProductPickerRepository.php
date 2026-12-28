<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Database\LikeSearch;
use Florex\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Products for an admin picker (the offer form's product dropdown): active or
 * not, because an admin may line up a product before switching it on - the
 * storefront resolver hides it until then. An archived one is not offered.
 *
 * Its own small class so the picker never leans on the list-screen queries in
 * `ProductAdminRepository`.
 */
class ProductPickerRepository
{
    /**
     * Products matching a typed name or SKU, optionally only those in the given
     * categories, in name order. At most `$limit` rows.
     *
     * @param  array<int, int>  $categoryIds
     * @return Collection<int, Product>
     */
    public function search(array $categoryIds, string $term, int $limit): Collection
    {
        $term = trim($term);

        return Product::query()
            ->select(['id', 'name', 'sku', 'is_active', 'category_id'])
            ->whereNull('archived_at')
            ->when($categoryIds !== [], fn (Builder $builder) => $builder->whereIn('category_id', $categoryIds))
            ->when($term !== '', fn (Builder $builder) => $builder->where(function (Builder $match) use ($term): void {
                LikeSearch::where($match, 'name', $term);
                LikeSearch::orWhere($match, 'sku', $term);
            }))
            ->orderBy('name')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * The products with these ids, in the order given; an id with no product
     * is dropped.
     *
     * @param  array<int, int>  $ids
     * @return array<int, Product>
     */
    public function findInOrder(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $found = Product::query()->whereKey($ids)->get(['id', 'name', 'sku', 'is_active'])->keyBy('id');

        return array_values(array_filter(array_map(fn (int $id): ?Product => $found->get($id), $ids)));
    }

    /**
     * A product a button can link to, by id or by its page slug.
     */
    public function forLink(?int $id, ?string $slug = null): ?Product
    {
        return Product::query()
            ->when($id !== null, fn (Builder $builder) => $builder->whereKey($id), fn (Builder $builder) => $builder->where('slug', (string) $slug))
            ->first(['id', 'name', 'sku', 'slug', 'is_active']);
    }
}
