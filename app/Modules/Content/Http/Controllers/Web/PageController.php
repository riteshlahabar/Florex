<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Web;

use Florex\Content\Actions\GetPageAction;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Information pages - about, delivery, policies and anything the client adds
 * later - all resolve through this one controller from the `pages` table.
 *
 * The Action returns null for an unknown or unpublished slug; raising the 404
 * is this controller's job, so the API can turn the same null into an error
 * envelope instead.
 */
class PageController
{
    public function __invoke(string $slug, GetPageAction $getPage): View
    {
        $page = $getPage->handle($slug);

        if ($page === null) {
            throw new NotFoundHttpException;
        }

        return view('storefront.page', [
            'page' => $page,
        ]);
    }
}
