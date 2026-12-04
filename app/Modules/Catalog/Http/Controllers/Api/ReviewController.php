<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use App\Support\Api\ErrorCode;
use Florex\Catalog\Actions\FindProductAction;
use Florex\Catalog\Actions\ListApprovedReviewsAction;
use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Http\Requests\SubmitReviewRequest;
use Florex\Catalog\Http\Resources\ReviewResource;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Product reviews: reading is public, writing is not.
 *
 * Approved reviews only on the way out - enforced in the repository, so no
 * caller can surface a pending or rejected one. On the way in, the Action
 * decides moderation status and whether the review is verified; this controller
 * validates and delegates.
 */
final class ReviewController extends Controller
{
    /**
     * GET /products/{slug}/reviews
     */
    public function index(
        Request $request,
        string $slug,
        FindProductAction $findProduct,
        ListApprovedReviewsAction $listReviews,
    ): JsonResponse {
        $product = $findProduct->handle($slug);

        if ($product === null) {
            return $this->productNotFound();
        }

        $perPage = min(
            (int) config('api.pagination.max_per_page', 60),
            max(1, (int) $request->integer('per_page', 10)),
        );

        return ApiResponse::paginated(
            $listReviews->handle($product, $perPage),
            ReviewResource::class,
        );
    }

    /**
     * POST /products/{slug}/reviews
     *
     * The response is deliberately not the review: it lands `pending` and is
     * not visible until a moderator approves it, so returning it as created
     * content would imply it is live. The client gets an acknowledgement and
     * the moderation state instead.
     */
    public function store(
        SubmitReviewRequest $request,
        string $slug,
        FindProductAction $findProduct,
        SubmitReviewAction $submitReview,
    ): JsonResponse {
        $product = $findProduct->handle($slug);

        if ($product === null) {
            return $this->productNotFound();
        }

        /** @var User $user */
        $user = $request->user();

        // A duplicate, or a rating outside 1-5, raises a DomainRuleException
        // that the renderer turns into REVIEW_ALREADY_SUBMITTED or
        // INVALID_REVIEW_RATING.
        $review = $submitReview->handle(
            product: $product,
            user: $user,
            rating: $request->rating(),
            body: $request->body(),
        );

        return ApiResponse::created([
            'status' => $review->status->value,
            'is_verified' => (bool) $review->is_verified,
            'message' => 'Thank you. Your review will appear once it has been checked.',
        ]);
    }

    private function productNotFound(): JsonResponse
    {
        return ApiResponse::error(
            ErrorCode::NOT_FOUND,
            'That product is no longer available.',
            status: Response::HTTP_NOT_FOUND,
        );
    }
}
