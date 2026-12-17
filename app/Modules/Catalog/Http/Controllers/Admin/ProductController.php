<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\AddProductImageAction;
use Florex\Catalog\Actions\DeleteProductAction;
use Florex\Catalog\Actions\SaveProductAction;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Http\Requests\Admin\ProductRequest;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ColourRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Products.
 *
 * The edit screen is also where variants are managed, because a product with no
 * active variant has no price and the shop renders it as unavailable - sending
 * an admin to a second screen to finish creating something buyable is how a
 * product ships unbuyable.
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

    public function index(): View
    {
        return view('admin.catalog.products.index');
    }

    public function create(): View
    {
        return view('admin.catalog.products.form', [
            'product' => null,
            'categories' => $this->categories->selectableParents(),
            'colours' => $this->colours->allForPicker(),
        ]);
    }

    public function store(ProductRequest $request, SaveProductAction $save, AddProductImageAction $addImage): RedirectResponse
    {
        $product = $save->handle(null, $request->productAttributes(), $request->colourIds());
        $this->saveMainImages($request, $product, $addImage);

        // Straight to the edit screen, not back to the list: the product has no
        // variant yet, so it has no price and cannot be bought. The next step
        // is on that page.
        return redirect()
            ->route('admin.catalog.products.edit', $product)
            ->with('status', "Product {$product->name} added. Add a variant to give it a price.");
    }

    public function edit(Product $product): View
    {
        return view('admin.catalog.products.form', [
            'product' => $product->load(['variants' => fn ($variants) => $variants
                ->orderBy('sort_order')->orderBy('id'), 'colours:id', 'allImages']),
            'categories' => $this->categories->selectableParents(),
            'colours' => $this->colours->allForPicker(),
        ]);
    }

    public function update(
        ProductRequest $request,
        Product $product,
        SaveProductAction $save,
        AddProductImageAction $addImage,
    ): RedirectResponse {
        $save->handle($product, $request->productAttributes(), $request->colourIds());
        $this->saveMainImages($request, $product, $addImage);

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

    public function destroy(Product $product, DeleteProductAction $delete): RedirectResponse
    {
        $name = $product->name;

        $delete->handle($product);

        return redirect()->route('admin.catalog.products.index')->with('status', "Product {$name} deleted.");
    }

    private function saveMainImages(ProductRequest $request, Product $product, AddProductImageAction $addImage): void
    {
        foreach ([
            [$request->mainDesktopImage(), ProductImageKind::MainDesktop],
            [$request->mainMobileImage(), ProductImageKind::MainMobile],
        ] as [$file, $kind]) {
            if ($file !== null) {
                $addImage->handle($product, $file, $kind, $product->name, null);
            }
        }
    }
}
