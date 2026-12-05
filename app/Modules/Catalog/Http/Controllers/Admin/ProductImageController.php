<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\AddProductImageAction;
use Florex\Catalog\Http\Requests\Admin\ProductImageRequest;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Repositories\Admin\ProductImageRepository;
use Illuminate\Http\RedirectResponse;

/**
 * A product's photo gallery, from its edit screen.
 *
 * Nested with **scoped bindings** like variants: `/products/7/images/12` 404s
 * unless image 12 belongs to product 7, so one product's URL cannot reorder or
 * remove another product's photos.
 *
 * Removing a photo removes it from the gallery only; the file stays in the
 * media library, where it may be used elsewhere.
 */
final class ProductImageController extends Controller
{
    public function store(ProductImageRequest $request, Product $product, AddProductImageAction $add): RedirectResponse
    {
        $add->handle(
            $product,
            $request->upload(),
            $request->libraryPath(),
            $request->altText(),
            $request->sortOrder(),
            $request->user('admin')?->id,
        );

        return back()->with('status', 'Photo added to the gallery.');
    }

    public function update(
        ProductImageRequest $request,
        Product $product,
        ProductImage $image,
        ProductImageRepository $images,
    ): RedirectResponse {
        $attributes = ['alt' => $request->altText()];

        if ($request->sortOrder() !== null) {
            $attributes['sort_order'] = $request->sortOrder();
        }

        $images->update($image, $attributes);

        return back()->with('status', 'Photo updated.');
    }

    public function destroy(Product $product, ProductImage $image, ProductImageRepository $images): RedirectResponse
    {
        $images->remove($image);

        return back()->with('status', 'Photo removed from the gallery. The file is still in the media library.');
    }
}
