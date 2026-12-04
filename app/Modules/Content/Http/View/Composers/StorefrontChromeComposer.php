<?php

declare(strict_types=1);

namespace Florex\Content\Http\View\Composers;

use Florex\Content\Actions\GetMenuAction;
use Florex\Content\Actions\GetMenuWithItemsAction;
use Florex\Content\Data\MenuWithItems;
use Florex\Content\Enums\MenuLocation;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Supplies the storefront chrome - the navigation every page renders.
 *
 * It lives here rather than in each of the sixteen storefront controllers
 * because the header and footer are not any one page's data; a controller
 * that forgot to pass them would simply render a page with no navigation. The
 * Blade components still receive it as data and never query for it
 * themselves.
 *
 * The header needs only items. The footer columns need the menu's *name* too,
 * because those headings are admin-editable copy - hardcoding "My Account"
 * into Blade would break the rule that every customer-visible string is a row
 * the admin can edit.
 *
 * Nothing is cached here. The repositories already cache through
 * `App\Support\Cache\ModelCache`, which stores raw attribute rows rather than
 * models; re-caching the hydrated models at this layer is exactly the mistake
 * that broke every cached read on its second request.
 */
class StorefrontChromeComposer
{
    /**
     * Footer columns, in the order they appear. A location with no menu
     * configured is skipped rather than rendered as an empty column.
     */
    private const FOOTER_LOCATIONS = [
        MenuLocation::FooterAccount,
        MenuLocation::FooterExplore,
        MenuLocation::FooterService,
    ];

    public function __construct(
        private readonly GetMenuAction $getMenu,
        private readonly GetMenuWithItemsAction $getMenuWithItems,
    ) {}

    public function compose(View $view): void
    {
        $view->with([
            'headerMenu' => $this->getMenu->handle(MenuLocation::Header),
            'footerMenus' => $this->footerMenus(),
        ]);
    }

    /**
     * @return Collection<int, MenuWithItems>
     */
    private function footerMenus(): Collection
    {
        return collect(self::FOOTER_LOCATIONS)
            ->map(fn (MenuLocation $location): ?MenuWithItems => $this->getMenuWithItems->handle($location))
            ->filter(fn (?MenuWithItems $menu): bool => $menu !== null && ! $menu->isEmpty())
            ->values();
    }
}
