<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use App\Support\Api\ErrorCode;
use Florex\Catalog\Actions\ListCategoriesAction;
use Florex\Catalog\Http\Resources\CategoryResource;
use Florex\Content\Actions\GetFaqsAction;
use Florex\Content\Actions\GetMenuAction;
use Florex\Content\Actions\GetPageAction;
use Florex\Content\Actions\GetSettingsAction;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Http\Resources\FaqResource;
use Florex\Content\Http\Resources\MenuItemResource;
use Florex\Content\Http\Resources\PageResource;
use Florex\Content\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin-editable content the clients read: settings, menus, CMS pages and
 * FAQs.
 *
 * Nothing here is hardcoded on either client. Every string, link and menu item
 * is a row an admin edits, which is why the app home screen is as dynamic as
 * the web one.
 */
final class ContentController extends Controller
{
    /**
     * GET /content/bootstrap
     *
     * Everything the app needs to draw its chrome, in one round trip: the
     * settings map, the header menu, the category tree and the version gate.
     * Four calls on a cold start is three too many on a slow connection.
     */
    public function bootstrap(
        GetSettingsAction $getSettings,
        GetMenuAction $getMenu,
        ListCategoriesAction $listCategories,
    ): JsonResponse {
        return ApiResponse::data([
            'settings' => $getSettings->handle(),
            'menu' => MenuItemResource::collection($getMenu->handle(MenuLocation::Header))->resolve(),
            'categories' => CategoryResource::collection($listCategories->handle())->resolve(),
            'versions' => config('api.versions', []),
        ]);
    }

    /**
     * GET /content/settings
     */
    public function settings(GetSettingsAction $getSettings): JsonResponse
    {
        return ApiResponse::data($getSettings->handle());
    }

    /**
     * GET /content/menus/{location}
     *
     * An unconfigured location returns an empty list rather than an error - a
     * client asking for a menu an admin has not filled in yet is not a failure.
     * An unknown location name is a 404, because there is no such menu.
     */
    public function menu(string $location, GetMenuAction $getMenu): JsonResponse
    {
        $menuLocation = MenuLocation::tryFrom($location);

        if ($menuLocation === null) {
            return $this->notFound('There is no menu in that position.');
        }

        return ApiResponse::data(
            MenuItemResource::collection($getMenu->handle($menuLocation)),
        );
    }

    /**
     * GET /content/pages/{slug}
     */
    public function page(string $slug, GetPageAction $getPage): JsonResponse
    {
        $page = $getPage->handle($slug);

        if ($page === null) {
            return $this->notFound('That page is not available.');
        }

        return ApiResponse::data(new PageResource($page));
    }

    /**
     * GET /content/faqs
     *
     * Grouped by category, in the admin's order. A list of groups rather than
     * an object keyed by category name, so the order survives JSON encoding.
     */
    public function faqs(GetFaqsAction $getFaqs): JsonResponse
    {
        /** @var Collection<string, Collection<int, Faq>> $grouped */
        $grouped = $getFaqs->handle();

        return ApiResponse::data(
            $grouped->map(fn (Collection $faqs, string $category): array => [
                'category' => $category,
                'items' => FaqResource::collection($faqs)->resolve(),
            ])->values()->all(),
        );
    }

    private function notFound(string $message): JsonResponse
    {
        return ApiResponse::error(ErrorCode::NOT_FOUND, $message, status: Response::HTTP_NOT_FOUND);
    }
}
