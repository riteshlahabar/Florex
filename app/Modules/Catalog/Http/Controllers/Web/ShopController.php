<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Web;

use Florex\Catalog\Actions\FindCategoryAction;
use Florex\Catalog\Actions\ListCategoriesWithCountsAction;
use Florex\Catalog\Actions\ListColoursAction;
use Florex\Catalog\Actions\ListProductsAction;
use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Enums\ProductSort;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Shop, category and search. All three are the same listing with a different
 * field filled in on ProductFilters, so they share one Action and one view -
 * the prototype's three near-identical pages became one code path.
 *
 * Filtering, sorting and paging are all server-side: the prototype filtered a
 * hardcoded array in the browser, which meant its result count, its
 * pagination and its sort could never agree with each other.
 *
 * `SettingsRepository` is read directly on purpose - it is a shared primitive
 * in CLAUDE.md, and the `setting()` helper wraps the same object. Everything
 * else goes through an Action, the sidebar counts included: they come from
 * `ListCategoriesWithCountsAction`, which applies the same sellable predicate
 * the product listing does, so a count and the grid it links to cannot
 * disagree about what can be bought.
 */
class ShopController
{
    public function __construct(
        private readonly ListProductsAction $listProducts,
        private readonly FindCategoryAction $findCategory,
        private readonly ListColoursAction $listColours,
        private readonly ListCategoriesWithCountsAction $listCategoriesWithCounts,
        private readonly SettingsRepository $settings,
        private readonly PriceAccess $access,
    ) {}

    public function index(Request $request): View
    {
        return view('storefront.shop.index', [
            ...$this->sidebar(),
            'heading' => 'Shop All Flowers',
            'products' => $this->listProducts->handle($this->filters($request)),
            'breadcrumbs' => [['label' => 'Shop']],
        ]);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        return view('storefront.shop.search', [
            ...$this->sidebar(),
            'term' => $term,
            'heading' => $term === '' ? 'Search' : 'Results for "'.$term.'"',
            'products' => $this->listProducts->handle($this->filters($request)),
            'breadcrumbs' => [['label' => 'Search']],
        ]);
    }

    public function category(string $slug, Request $request): View
    {
        $category = $this->findCategory->handle($slug);

        if ($category === null) {
            throw new NotFoundHttpException;
        }

        return view('storefront.shop.index', [
            ...$this->sidebar(),
            'heading' => $category->name,
            'intro' => $category->description,
            'activeCategory' => $category,
            'products' => $this->listProducts->handle($this->filters($request), $category),
            'breadcrumbs' => [['label' => $category->name]],
        ]);
    }

    /**
     * Request input is normalised by the DTO, not here, so a hand-edited query
     * string cannot reach the repository unchecked. An unknown sort falls back
     * to featured rather than erroring - the API validates strictly and 422s,
     * which is a deliberate difference: a shared link should not break.
     */
    private function filters(Request $request): ProductFilters
    {
        return ProductFilters::fromRequest(
            $request->query(),
            $this->settings->integer('shop.per_page', 12),
        );
    }

    /**
     * Sorting by price is offered only to a customer who may see prices.
     *
     * @return array<string, string>
     */
    private function sortOptions(): array
    {
        $options = $this->settings->json('shop.sort_options');

        return $this->access->visible()
            ? $options
            : array_filter($options, fn (string $sort): bool => ! ProductSort::fromRequest($sort)->sortsByPrice(), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Filter options shared by all three screens.
     *
     * @return array<string, mixed>
     */
    private function sidebar(): array
    {
        return [
            'filterCategories' => $this->listCategoriesWithCounts->handle(),
            'filterColours' => $this->listColours->handle(),
            'sortOptions' => $this->sortOptions(),
            'intro' => null,
            'activeCategory' => null,
        ];
    }
}
