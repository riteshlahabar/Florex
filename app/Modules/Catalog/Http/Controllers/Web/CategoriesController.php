<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Web;

use Florex\Catalog\Actions\ListCategoriesAction;
use Illuminate\Contracts\View\View;

/**
 * The prototype's "Flower Categories" page (`category.html`): a card per
 * top-level category, each linking into that category's listing.
 */
class CategoriesController
{
    public function __invoke(ListCategoriesAction $listCategories): View
    {
        return view('storefront.shop.categories', [
            'categories' => $listCategories->handle(),
        ]);
    }
}
