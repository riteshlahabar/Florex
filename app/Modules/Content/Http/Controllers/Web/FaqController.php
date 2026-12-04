<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Web;

use Florex\Content\Actions\GetFaqsAction;
use Illuminate\Contracts\View\View;

/**
 * The FAQ page. Questions are admin-managed rows grouped by category, so the
 * client can add, reword and reorder them without a code change.
 */
class FaqController
{
    public function __invoke(GetFaqsAction $getFaqs): View
    {
        return view('storefront.faq', [
            'faqGroups' => $getFaqs->handle(),
        ]);
    }
}
