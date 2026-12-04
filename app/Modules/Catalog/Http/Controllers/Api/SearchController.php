<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Catalog\Actions\ListProductsAction;
use Florex\Catalog\Http\Requests\SearchRequest;
use Florex\Catalog\Http\Resources\ProductCardResource;
use Illuminate\Http\JsonResponse;

/**
 * GET /search
 *
 * Deliberately the same Action and the same filter object as /products -
 * search is a filter, not a separate feature, so results sort and narrow
 * identically to the shop.
 */
final class SearchController extends Controller
{
    public function __invoke(SearchRequest $request, ListProductsAction $listProducts): JsonResponse
    {
        $filters = $request->filters();

        return ApiResponse::paginated(
            $listProducts->handle($filters),
            ProductCardResource::class,
            ['query' => $filters->search, 'sort' => $filters->sort->value],
        );
    }
}
