<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Enums\ProductLabel;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Concerns\AppliesProductFilters;
use Florex\Catalog\Repositories\Concerns\FiltersSellable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every product query the storefront and the API make. One filtered listing
 * method backs /shop, /category/{slug} and /search, so the three screens cannot
 * drift apart in what they treat as visible or in how they sort.
 */
class ProductRepository
{
    use AppliesProductFilters, FiltersSellable;

    /**
     * @param  int|null  $categoryId  the category page being shown, if any
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginateFiltered(ProductFilters $filters, ?int $categoryId = null): LengthAwarePaginator
    {
        $query = $this->visible()
            ->select('products.*')
            ->selectSub($this->minSellablePriceSubquery(), 'min_price_paise');

        $this->applyCategory($query, $filters, $categoryId);
        $this->applyColours($query, $filters);
        $this->applySearch($query, $filters);
        $this->applyPriceRange($query, $filters);

        if ($filters->availableOnly) {
            $this->whereHasVariantInStock($query);
        } elseif ($filters->sort->sortsByPrice()) {
            $this->whereHasSellableVariant($query);
        }

        foreach ($filters->sort->orderBy() as $order) {
            $query->orderBy($order['column'], $order['direction']);
        }

        return $query->paginate($filters->perPage)->withQueryString();
    }

    /**
     * Slug and last change of every product with a public page, for the sitemap.
     *
     * @return Collection<int, Product>
     */
    public function forSitemap(): Collection
    {
        return $this->whereOnSale(Product::query())
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at']);
    }

    /**
     * The product alone, nothing eager-loaded. For callers that need the record
     * rather than the whole product page, so they do not pay for a gallery, a
     * variant list and a colour join they will not read.
     */
    public function findBySlug(string $slug): ?Product
    {
        return $this->whereOnSale(Product::query())
            ->where('slug', $slug)
            ->first();
    }

    /**
     * The product page. Null rather than an exception, so the caller decides
     * what a miss means - a 404 on the web, an error envelope in the API.
     */
    public function findBySlugForDetail(string $slug): ?Product
    {
        return $this->whereOnSale(Product::query())
            ->where('slug', $slug)
            ->with([
                'category',
                'images' => fn ($images) => $images->orderBy('sort_order')->orderBy('id'),
                'mobileImages' => fn ($images) => $images->orderBy('sort_order')->orderBy('id'),
                'variants' => fn ($variants) => $variants->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
                // Each variant's photos, for its gallery and the API `images`.
                'variants.images',
                'colours' => fn ($colours) => $colours->where('is_active', true)->orderBy('sort_order'),
            ])
            ->first();
    }

    /**
     * Admin-curated related products first, in their pivot order, topped up
     * from the same category so the block is never half empty.
     *
     * @return Collection<int, Product>
     */
    public function relatedFor(Product $product, int $limit = 4): Collection
    {
        // The pivot query is hand-rolled for `related_products.sort_order`, but
        // it loads the SAME relations as visible() - otherwise a curated related
        // card costs two queries where a fallback one costs none, and shows an
        // unordered image where the shop grid shows the admin's primary one.
        $curated = $product->relatedProducts()
            ->where(fn (Builder $related) => $this->whereOnSale($related))
            ->orderBy('related_products.sort_order')
            ->with(self::cardEagerLoads())
            ->take($limit)
            ->get();

        if ($curated->count() >= $limit) {
            return $curated;
        }

        $fallback = $this->visible()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->whereKeyNot($curated->modelKeys())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit - $curated->count())
            ->get();

        return $curated->concat($fallback);
    }

    /**
     * @return Collection<int, Product>
     */
    public function featured(int $limit = 8): Collection
    {
        return $this->visible()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit)
            ->get();
    }

    /**
     * Products carrying one of the shop labels, for a homepage carousel.
     *
     * @return Collection<int, Product>
     */
    public function labelled(ProductLabel $label, int $limit = 8): Collection
    {
        return $this->visible()
            ->where($label->column(), true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function newest(int $limit = 8): Collection
    {
        return $this->visible()->latest('id')->take($limit)->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function byCategory(int $categoryId, int $limit = 8): Collection
    {
        return $this->byCategories([$categoryId], $limit);
    }

    /**
     * Products across any of the given categories - what a `category_ids`
     * selection in a home section or an offer config means.
     *
     * @param  array<int, int>  $categoryIds
     * @return Collection<int, Product>
     */
    public function byCategories(array $categoryIds, int $limit = 8): Collection
    {
        if ($categoryIds === []) {
            return new Collection;
        }

        return $this->visible()
            ->whereIn('category_id', $categoryIds)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit)
            ->get();
    }

    /**
     * Manual selection, returned in the order the ids were given so an admin's
     * arrangement of a carousel is preserved.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Product>
     */
    public function byIds(array $ids, int $limit = 8): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $found = $this->visible()->whereKey($ids)->take($limit)->get()->keyBy('id');

        $ordered = [];

        foreach ($ids as $id) {
            if ($found->has($id)) {
                $ordered[] = $found->get($id);
            }
        }

        return new Collection($ordered);
    }

    /**
     * Products with a sellable variant marked down against its MRP - the home
     * carousel's "offer" selection mode.
     *
     * @return Collection<int, Product>
     */
    public function offerProducts(int $limit = 8): Collection
    {
        return $this->visible()
            ->whereHas('variants', fn (Builder $variants) => $variants
                ->where('is_active', true)
                ->whereNotNull('mrp_paise')
                ->whereColumn('mrp_paise', '>', 'price_paise'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit)
            ->get();
    }

    /**
     * Everything a product card renders, in one place.
     *
     * Any query that returns products for a card must use this. A branch that
     * eager-loads its own subset is how the same product ends up costing two
     * queries on one surface and none on another, and showing a different photo
     * on each - visible at 200 OK, only by counting queries or comparing two
     * renderings.
     *
     * @return array<string, callable|string>
     */
    private static function cardEagerLoads(): array
    {
        return [
            'category' => fn ($category) => $category,
            'images' => fn ($images) => $images->orderBy('sort_order')->orderBy('id'),
            'mobileImages' => fn ($images) => $images->orderBy('sort_order')->orderBy('id'),
            'variants' => fn ($variants) => $variants->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id'),
            'variants.images',
        ];
    }

    /**
     * The base visibility rule plus the card eager loads.
     *
     * @return Builder<Product>
     */
    private function visible(): Builder
    {
        return $this->whereOnSale(Product::query())
            ->with(self::cardEagerLoads());
    }
}
