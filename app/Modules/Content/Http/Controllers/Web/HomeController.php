<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Web;

use Florex\Content\Actions\ResolveHomeSectionsAction;
use Illuminate\Contracts\View\View;

/**
 * The homepage, composed of typed orderable sections the admin controls.
 *
 * Nothing here decides what the homepage looks like: the rows decide, and the
 * Action resolves each section's items - banners, categories, products or
 * reviews - before they reach the view. The Flutter home screen renders from
 * the same Action, which is what stops the web and the app disagreeing about
 * what the homepage contains.
 *
 * Sections that resolve to nothing are dropped by the Action, so an empty
 * carousel never reaches the page as a bare heading.
 */
class HomeController
{
    public function __invoke(ResolveHomeSectionsAction $resolveSections): View
    {
        return view('storefront.home', [
            'sections' => $resolveSections->handle(),
        ]);
    }
}
