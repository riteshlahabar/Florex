<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Catalog\Actions\CatalogLinkAction;
use Florex\Catalog\Actions\SearchPickerCategoriesAction;
use Florex\Catalog\Actions\SearchPickerProductsAction;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The search behind a banner button's "goes to" dropdown on the banner
 * slider form: products by name or SKU, or categories by name, at most
 * LIMIT, as `[{id, label}]` (public/admin/js/banner-link-picker.js).
 */
final class BannerLinkSearchController extends Controller
{
    public const int LIMIT = 20;

    public function __invoke(Request $request, SearchPickerProductsAction $products, SearchPickerCategoriesAction $categories): JsonResponse
    {
        $type = $request->query('type');
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        abort_unless(in_array($type, [CatalogLinkAction::PRODUCT, CatalogLinkAction::CATEGORY], true), 404);

        $results = $type === CatalogLinkAction::PRODUCT
            ? $products->handle([], $term, self::LIMIT)->map(fn (Product $product): array => [
                'id' => $product->id, 'label' => CatalogLinkAction::productLabel($product),
            ])
            : $categories->handle($term, self::LIMIT)->map(fn (Category $category): array => [
                'id' => $category->id, 'label' => CatalogLinkAction::categoryLabel($category),
            ]);

        return response()->json($results->values());
    }
}
