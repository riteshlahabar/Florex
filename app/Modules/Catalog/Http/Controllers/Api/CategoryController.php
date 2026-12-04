<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Catalog\Actions\ListCategoriesAction;
use Florex\Catalog\Http\Resources\CategoryResource;
use Illuminate\Http\JsonResponse;

/**
 * GET /categories - the menu tree, cached, with children nested.
 *
 * The same Action backs the storefront nav and the home category grid, so the
 * app and the web can never show a different taxonomy.
 */
final class CategoryController extends Controller
{
    public function index(ListCategoriesAction $listCategories): JsonResponse
    {
        return ApiResponse::data(
            CategoryResource::collection($listCategories->handle()),
        );
    }
}
