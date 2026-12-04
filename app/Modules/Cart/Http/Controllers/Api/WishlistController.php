<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Cart\Actions\AddToWishlistAction;
use Florex\Cart\Actions\ListWishlistAction;
use Florex\Cart\Actions\RemoveFromWishlistAction;
use Florex\Cart\Http\Requests\StoreWishlistItemRequest;
use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Http\Resources\ProductCardResource;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The wishlist. Authenticated only - unlike the cart, there is no guest
 * wishlist: it is a list a customer comes back to, which means it needs an
 * account to come back to.
 *
 * The rows are returned as product cards rather than as wishlist records. The
 * client renders them in the same grid as the shop, and the wishlist id is of
 * no use to it: removal is by product id, which is what the heart button on a
 * product already knows.
 */
final class WishlistController extends Controller
{
    /**
     * GET /wishlist
     */
    public function index(Request $request, ListWishlistAction $listWishlist): JsonResponse
    {
        $perPage = min(
            (int) config('api.pagination.max_per_page', 60),
            max(1, (int) $request->integer('per_page', 12)),
        );

        $wishlist = $listWishlist->handle($this->callerId($request), $perPage);

        return ApiResponse::paginated(
            $wishlist,
            fn (Wishlist $entry): ?array => $entry->product === null
                ? null
                : (new ProductCardResource($entry->product))->resolve($request),
        );
    }

    /**
     * POST /wishlist
     *
     * Idempotent - adding a product already on the list is a success, so a
     * double-tapped heart does not become an error the customer has to read.
     */
    public function store(StoreWishlistItemRequest $request, AddToWishlistAction $addToWishlist): JsonResponse
    {
        $addToWishlist->handle($this->callerId($request), $request->productId());

        return ApiResponse::created(['ok' => true]);
    }

    /**
     * DELETE /wishlist/{productId}
     *
     * Scoped to the caller inside the Action, so one customer cannot clear
     * another's list. Also idempotent, for the same reason as adding.
     */
    public function destroy(
        Request $request,
        int $productId,
        RemoveFromWishlistAction $removeFromWishlist,
    ): JsonResponse {
        $removeFromWishlist->handle($this->callerId($request), $productId);

        return ApiResponse::ok();
    }

    private function callerId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();

        return (int) $user->getAuthIdentifier();
    }
}
