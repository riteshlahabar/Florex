<?php

declare(strict_types=1);

namespace Florex\Content\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Content\Http\Livewire\Admin\ContactSubmissionsTable;
use Florex\Content\Http\Livewire\Admin\HomeCarouselPicker;
use Florex\Content\Http\Livewire\Admin\HomeSectionsTable;
use Florex\Content\Http\Livewire\Admin\MenuItemsTable;
use Florex\Content\Http\Livewire\Admin\PagesTable;
use Florex\Content\Http\Livewire\Admin\SettingsTable;
use Florex\Content\Http\View\Composers\StorefrontChromeComposer;
use Florex\Content\View\Components\Analytics;
use Florex\Content\View\Components\SeoTags;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

class ContentServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Content';

    public function boot(): void
    {
        parent::boot();

        /*
         | The storefront's navigation is attached to the layout itself, so no
         | page can render without it. Bound to the layout component rather
         | than with a wildcard, so an admin or API view never pays for a menu
         | query it does not use.
         */
        View::composer('components.layouts.storefront', StorefrontChromeComposer::class);

        Blade::component('storefront.analytics', Analytics::class);
        Blade::component('storefront.seo', SeoTags::class);

        Livewire::component('admin.content.pages-table', PagesTable::class);
        Livewire::component('admin.content.home-sections-table', HomeSectionsTable::class);
        Livewire::component('admin.content.home-carousel-picker', HomeCarouselPicker::class);
        Livewire::component('admin.content.menu-items-table', MenuItemsTable::class);
        Livewire::component('admin.content.settings-table', SettingsTable::class);
        // Listed under Customers in the panel; the model lives here.
        Livewire::component('admin.customers.messages-table', ContactSubmissionsTable::class);
    }
}
