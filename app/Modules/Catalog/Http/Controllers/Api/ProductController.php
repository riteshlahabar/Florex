<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use App\Support\Api\ErrorCode;
use Florex\Catalog\Actions\FindCategoryAction;
use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Actions\GetOwnReviewStatusesAction;
use Florex\Catalog\Actions\GetProductDetailAction;
use Florex\Catalog\Actions\GetRelatedProductsAction;
use Florex\Catalog\Actions\ListProductsAction;
use Florex\Catalog\Http\Requests\ProductIndexRequest;
use Florex\Catalog\Http\Resources\ProductCardResource;
use Florex\Catalog\Http\Resources\ProductDetailResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The catalogue. All public - a customer browses before signing in.
 *
 * One Action backs the shop, a category and search, because they are the same
 * query with different fields filled in. Two code paths would eventually
 * disagree about what "price-low" means.
 */
final class ProductController extends Controller
{
    /**
     * GET /products
     *
     * A `category` slug expands to its descendants, so /products?category=roses
     * includes everything filed beneath roses.
     */
    public function index(
        ProductIndexRequest $request,
        ListProductsAction $listProducts,
        FindCategoryAction $findCategory,
    ): JsonResponse {
        $slug = $request->categorySlug();
        $category = $slug === null ? null : $findCategory->handle($slug);

        if ($slug !== null && $category === null) {
            return $this->notFound('That category no longer exists.');
        }

        $filters = $request->filters();

        return ApiResponse::paginated(
            $listProducts->handle($filters, $category),
            ProductCardResource::class,
            ['category' => $category?->slug, 'sort' => $filters->sort->value],
        );
    }

    /**
     * GET /products/{slug}
     *
     * The whole product page in one call: gallery, sellable variants, colours,
     * related products, rating breakdown and the first page of reviews.
     */
    public function show(
        Request $request,
        string $slug,
        GetProductDetailAction $getProductDetail,
        GetOwnReviewStatusesAction $ownReviews,
    ): JsonResponse {
        $detail = $getProductDetail->handle($slug);

        if ($detail === null) {
            return $this->notFound('That product is no longer available.');
        }

        // The route is public, so the token is read optionally: a guest gets
        // null. Per-caller, so it is added here and never cached with the detail.
        $userId = $request->user('sanctum')?->getAuthIdentifier();
        $myReviewStatus = $userId === null
            ? null
            : ($ownReviews->handle((int) $userId, [$detail->product->id])[$detail->product->id] ?? null);

        return ApiResponse::data(new ProductDetailResource($detail, $myReviewStatus));
    }

    /**
     * GET /products/{slug}/related
     *
     * Admin-curated first, topped up from the same category so the block is
     * never half empty. The lookup goes through FindProductAction rather than
     * the detail Action - the related block needs no reviews, no rating
     * breakdown and no second related query.
     */
    public function related(
        string $slug,
        FindProductAction $findProduct,
        GetRelatedProductsAction $getRelated,
    ): JsonResponse {
        $product = $findProduct->handle($slug);

        if ($product === null) {
            return $this->notFound('That product is no longer available.');
        }

        return ApiResponse::data(
            ProductCardResource::collection($getRelated->handle($product)),
        );
    }

    /**
     * A missing or inactive record answers 404 - never 403, which would
     * confirm the row exists.
     */
    private function notFound(string $message): JsonResponse
    {
        return ApiResponse::error(ErrorCode::NOT_FOUND, $message, status: Response::HTTP_NOT_FOUND);
    }
}
