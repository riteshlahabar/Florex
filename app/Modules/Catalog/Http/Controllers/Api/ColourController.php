<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Catalog\Actions\ListColoursAction;
use Florex\Catalog\Http\Resources\ColourResource;
use Illuminate\Http\JsonResponse;

/**
 * GET /colours - the swatches behind the shop's colour filter.
 *
 * Through the Action rather than the repository, even though it is a
 * pass-through today: the day colours gain an availability rule, both clients
 * get it at once.
 */
final class ColourController extends Controller
{
    public function index(ListColoursAction $listColours): JsonResponse
    {
        return ApiResponse::data(
            ColourResource::collection($listColours->handle()),
        );
    }
}
