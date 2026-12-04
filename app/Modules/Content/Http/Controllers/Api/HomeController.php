<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Content\Actions\ResolveHomeSectionsAction;
use Florex\Content\Http\Resources\HomeSectionResource;
use Illuminate\Http\JsonResponse;

/**
 * GET /content/home
 *
 * The app home screen, admin-driven: typed sections in the admin's order, with
 * their rows already resolved.
 *
 * Sections that resolve to nothing are dropped by the Action - an empty
 * carousel, or testimonials before any review has been approved. So the number
 * of sections returned is not fixed, and a client must render what it is given
 * rather than expect a known list.
 */
final class HomeController extends Controller
{
    public function __invoke(ResolveHomeSectionsAction $resolveHomeSections): JsonResponse
    {
        $sections = $resolveHomeSections->handle();

        return ApiResponse::data(
            HomeSectionResource::collection($sections),
            ['section_count' => $sections->count()],
        );
    }
}
