<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use App\Support\Api\ApiResponse;
use Florex\Catalog\Data\ProductDetailData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The whole product page in one response: the product, its related block, the
 * rating breakdown and the first page of approved reviews.
 *
 * The reviews carry their own nested pagination meta rather than the envelope's
 * top-level `meta`, which belongs to the product. Further pages come from
 * GET /products/{slug}/reviews.
 *
 * @property-read ProductDetailData $resource
 */
final class ProductDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $detail = $this->resource;

        return [
            'product' => (new ProductResource($detail->product))->resolve($request),
            'related' => ProductCardResource::collection($detail->related)->resolve($request),
            'reviews' => [
                'data' => ReviewResource::collection($detail->reviews->items())->resolve($request),
                'meta' => ApiResponse::paginationMeta($detail->reviews),
            ],
            'rating_breakdown' => $detail->ratingBreakdown,
            'approved_review_count' => $detail->approvedReviewCount(),
        ];
    }
}
