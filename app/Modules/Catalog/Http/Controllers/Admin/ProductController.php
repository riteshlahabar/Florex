<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\ArchiveProductAction;
use Florex\Catalog\Actions\DeleteProductAction;
use Florex\Catalog\Actions\DuplicateProductAction;
use Florex\Catalog\Actions\RestoreProductAction;
use Florex\Catalog\Actions\SaveProductAction;
use Florex\Catalog\Actions\SaveProductWithVariantsAction;
use Florex\Catalog\Http\Requests\Admin\ProductRequest;
use Florex\Catalog\Imports\ProductImporter;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ColourRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Products.
 *
 * One form holds the product, its variants and its photos, and saves them
 * together: a product with no active variant has no price and the shop renders
 * it as unavailable, so adding one is a single step.
 *
 * Permanent delete only for a product that was never ordered, reviewed or
 * featured in an offer or homepage section (DeleteProductAction); otherwise
 * switching it off is the way to remove it from the shop.
 */
final class ProductController extends Controller
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ColourRepository $colours,
    ) {}

    public function index(ProductImporter $importer): View
    {
        return view('admin.catalog.products.index', ['importHeadings' => $importer->headings()]);
    }

    public function create(): View
    {
        return view('admin.catalog.products.form', [
            'product' => null,
            'categoryOptions' => $this->categories->productFormOptions(),
            'colours' => $this->colours->allForPicker(),
        ]);
    }

    public function store(ProductRequest $request, SaveProductWithVariantsAction $save): RedirectResponse
    {
        $variants = $request->variantInputs();
        $product = $save->handle(null, $request->productAttributes(), $request->colourIds(), $variants, $request->photos());

        return redirect()
            ->route('admin.catalog.products.edit', $product)
            ->with('status', "Product {$product->name} added with ".count($variants).' '.Str::plural('variant', count($variants)).'.');
    }

    public function edit(Product $product): View
    {
        return view('admin.catalog.products.form', [
            'product' => $product->load(['variants' => fn ($variants) => $variants
                ->orderBy('sort_order')->orderBy('id'), 'variants.images', 'colours:id', 'allImages']),
            'categoryOptions' => $this->categories->productFormOptions(),
            'colours' => $this->colours->allForPicker(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, SaveProductWithVariantsAction $save): RedirectResponse
    {
        $save->handle($product, $request->productAttributes(), $request->colourIds(), $request->variantInputs(), $request->photos());

        return back()->with('status', "Product {$product->name} updated.");
    }

    public function toggle(Product $product, SaveProductAction $save): RedirectResponse
    {
        // Read before the save: the Action refreshes the model.
        $wasActive = (bool) $product->is_active;

        $save->handle($product, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$product->name} is no longer on sale."
            : "{$product->name} is back on sale.");
    }

    public function feature(Product $product, SaveProductAction $save): RedirectResponse
    {
        $wasFeatured = (bool) $product->is_featured;

        $save->handle($product, ['is_featured' => ! $wasFeatured]);

        return back()->with('status', $wasFeatured
            ? "{$product->name} removed from the featured list."
            : "{$product->name} added to the featured list.");
    }

    /** A copy to work on: off sale, no stock, open for editing. */
    public function duplicate(Product $product, DuplicateProductAction $duplicate): RedirectResponse
    {
        $copy = $duplicate->handle($product);

        return redirect()
            ->route('admin.catalog.products.edit', $copy)
            ->with('status', "{$copy->name} created, off sale and with no stock. Check its name, SKUs and prices, then switch it on.");
    }

    public function archive(Product $product, ArchiveProductAction $archive): RedirectResponse
    {
        $archive->handle($product);

        return back()->with('status', "{$product->name} archived. It is out of the shop and the product list; choose Status: Archived to find it.");
    }

    public function restore(Product $product, RestoreProductAction $restore): RedirectResponse
    {
        $restore->handle($product);

        return back()->with('status', "{$product->name} restored, off sale. Switch it on when it is ready to sell.");
    }

    public function destroy(Product $product, DeleteProductAction $delete): RedirectResponse
    {
        $name = $product->name;

        $delete->handle($product);

        return redirect()->route('admin.catalog.products.index')->with('status', "Product {$name} deleted.");
    }
}
