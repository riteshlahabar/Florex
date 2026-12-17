<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\SaveProductVariantAction;
use Florex\Catalog\Http\Requests\Admin\ProductVariantRequest;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;

/**
 * Variants, managed from their product's edit screen.
 *
 * Every route here is nested under its product **with scoped bindings**, so
 * `/products/7/variants/12` 404s unless variant 12 belongs to product 7. Taking
 * the variant as a top-level binding would be an IDOR: an admin with the
 * catalogue ability could repoint any variant in the shop from a URL meant for
 * one product - and the write would look perfectly legitimate in the audit
 * trail.
 *
 * No delete. `order_items.product_variant_id` references a variant, so deleting
 * one would cut the price history out from under a past order. Deactivating
 * removes it from sale and keeps the record.
 */
final class ProductVariantController extends Controller
{
    public function store(
        ProductVariantRequest $request,
        Product $product,
        SaveProductVariantAction $save,
    ): RedirectResponse {
        $variant = $save->handle($product, null, $request->variantAttributes(), $request->variantImage());

        return back()->with('status', "Variant {$variant->name} added at ₹{$variant->price_paise->rupees()}.");
    }

    public function update(
        ProductVariantRequest $request,
        Product $product,
        ProductVariant $variant,
        SaveProductVariantAction $save,
    ): RedirectResponse {
        $save->handle($product, $variant, $request->variantAttributes(), $request->variantImage(), $request->boolean('remove_image'));

        return back()->with('status', "Variant {$variant->name} updated.");
    }

    /**
     * One click from the variant list, so it must not need every other field.
     */
    public function toggle(
        Product $product,
        ProductVariant $variant,
        SaveProductVariantAction $save,
    ): RedirectResponse {
        // Read before the save: the Action refreshes the model.
        $wasActive = (bool) $variant->is_active;

        $save->handle($product, $variant, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "Variant {$variant->name} is no longer on sale."
            : "Variant {$variant->name} is on sale again.");
    }
}
