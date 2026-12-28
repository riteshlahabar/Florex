<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Database\LikeSearch;
use Carbon\CarbonImmutable;
use Florex\Catalog\Enums\ProductLabel;
use Florex\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Product queries for the admin list.
 *
 * Separate from `ProductRepository` rather than bolted onto it, for two
 * reasons. The storefront's repository is 246 lines and the project's limit is
 * 300, so this would not fit - but more importantly every query in there starts
 * from `visible()`, which hides inactive products and those with no sellable
 * variant. That is exactly the set an admin needs to see: a product nobody can
 * buy is the one they are looking for.
 */
class ProductAdminRepository implements TableSource
{
    public function findBySku(string $sku): ?Product
    {
        return Product::query()->where('sku', $sku)->first();
    }

    public function slugTaken(string $slug): bool
    {
        return Product::query()->where('slug', $slug)->exists();
    }

    public function skuTaken(string $sku): bool
    {
        return Product::query()->where('sku', $sku)->exists();
    }

    public function setArchivedAt(Product $product, ?CarbonImmutable $at): void
    {
        $product->forceFill(['archived_at' => $at])->save();
    }

    /**
     * Product ids for a list of SKUs, keyed by SKU. A SKU with no product is
     * simply absent, so the caller can name what was not found.
     *
     * @param  array<int, string>  $skus
     * @return array<string, int>
     */
    public function idsBySku(array $skus): array
    {
        return $skus === [] ? [] : Product::query()->whereIn('sku', $skus)->pluck('id', 'sku')->all();
    }

    /**
     * SKUs for a list of product ids, in the order given.
     *
     * @param  array<int, int>  $ids
     * @return array<int, string>
     */
    public function skusFor(array $ids): array
    {
        $skus = $ids === [] ? [] : Product::query()->whereIn('id', $ids)->pluck('sku', 'id')->all();

        return array_values(array_filter(array_map(fn (int $id): ?string => $skus[$id] ?? null, $ids)));
    }

    /**
     * What stops a permanent delete, in words for the admin - empty when it is
     * safe. Offers, coupons and homepage sections hold product ids in JSON, decoded here.
     *
     * @return array<int, string>
     */
    public function deletionBlockers(Product $product): array
    {
        $variantIds = $product->variants()->pluck('id');

        $counts = [
            'order line' => DB::table('order_items')->whereIn('product_variant_id', $variantIds)->count(),
            'review' => DB::table('reviews')->where('product_id', $product->id)->count(),
            'question' => DB::table('product_questions')->where('product_id', $product->id)->count(),
            'offer' => $this->jsonIdUses('offers', 'selection_config', (int) $product->id),
            'coupon' => $this->jsonIdUses('coupons', 'scope_config', (int) $product->id),
            'homepage section' => $this->jsonIdUses('home_sections', 'config', (int) $product->id),
        ];

        return array_values(array_filter(array_map(
            fn (string $thing, int $count): ?string => $count > 0 ? $count.' '.$thing.($count === 1 ? '' : 's') : null,
            array_keys($counts),
            $counts,
        )));
    }

    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->forTable($query)->paginate($query->perPage);
    }

    /**
     * @return LazyCollection<int, Product>
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->cursor();
    }

    /**
     * @return Builder<Product>
     */
    private function forTable(TableQuery $query): Builder
    {
        return Product::query()
            ->with(['category:id,name', 'variants'])
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(function (Builder $match) use ($term): void {
                    LikeSearch::where($match, 'products.name', $term);
                    LikeSearch::orWhere($match, 'products.slug', $term);
                    LikeSearch::orWhere($match, 'products.sku', $term);
                    // A staff member looking up "FLO-ROSE-010" may be
                    // holding a variant's SKU, not the product's.
                    $match->orWhereHas('variants', fn (Builder $variants) => LikeSearch::where($variants, 'sku', $term));
                });
            })
            ->when($query->filter('category') !== null, fn (Builder $builder) => $builder
                ->where('category_id', (int) $query->filter('category')))
            // The archive is out of the way unless it is asked for.
            ->when(
                $query->filter('status') === 'archived',
                fn (Builder $builder) => $builder->whereNotNull('archived_at'),
                fn (Builder $builder) => $builder->whereNull('archived_at'),
            )
            ->when(in_array($query->filter('status'), ['active', 'inactive'], true), fn (Builder $builder) => $builder
                ->where('is_active', $query->filter('status') === 'active'))
            ->when(ProductLabel::tryFrom((string) $query->filter('label')) !== null, fn (Builder $builder) => $builder
                ->where(ProductLabel::from((string) $query->filter('label'))->column(), true))
            ->when($query->filter('featured') !== null, fn (Builder $builder) => $builder
                ->where('is_featured', $query->filter('featured') === 'featured'))
            // The filter that earns its place: price lives on the variant, so a
            // product with no active variant renders on the storefront as
            // unavailable rather than as free. It is unbuyable and nothing on
            // the shop says so.
            ->when($query->filter('sellable') === 'no', fn (Builder $builder) => $builder
                ->whereDoesntHave('variants', fn (Builder $variants) => $variants->where('is_active', true)))
            ->when($query->filter('sellable') === 'yes', fn (Builder $builder) => $builder
                ->whereHas('variants', fn (Builder $variants) => $variants->where('is_active', true)))
            ->when(
                $query->sortColumn !== null,
                // The id settles ties, so no row repeats or goes missing between pages.
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection)->orderBy('products.id'),
                fn (Builder $builder) => $builder->orderBy('products.sort_order')->orderByDesc('products.id'),
            );
    }

    private function jsonIdUses(string $table, string $column, int $id): int
    {
        $uses = 0;

        foreach (DB::table($table)->whereNotNull($column)->pluck($column) as $json) {
            $ids = (array) (json_decode((string) $json, true)['product_ids'] ?? []);
            $uses += in_array($id, array_map('intval', $ids), true) ? 1 : 0;
        }

        return $uses;
    }
}
