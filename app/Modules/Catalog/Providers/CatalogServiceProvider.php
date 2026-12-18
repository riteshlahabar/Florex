<?php

declare(strict_types=1);

namespace Florex\Catalog\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Http\Livewire\Admin\CategoriesTable;
use Florex\Catalog\Http\Livewire\Admin\ColoursTable;
use Florex\Catalog\Http\Livewire\Admin\ProductsTable;
use Florex\Catalog\Http\Livewire\Admin\ReviewsTable;
use Florex\Catalog\Http\Livewire\Admin\SubCategoriesTable;
use Florex\Catalog\Http\Livewire\Storefront\ShopFilters;
use Florex\Catalog\Models\Category;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

class CatalogServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Catalog';

    /**
     * Livewire's own discovery looks in `app/Livewire`, which does not exist
     * here - components live inside their module, so each module registers its
     * own by name. The name is also what the Blade tag uses
     * (`<livewire:admin.catalog.colours-table />`), so it is namespaced by
     * surface and module rather than being a bare class name.
     */
    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.catalog.categories-table', CategoriesTable::class);
        Livewire::component('admin.catalog.colours-table', ColoursTable::class);
        Livewire::component('admin.catalog.products-table', ProductsTable::class);
        Livewire::component('admin.catalog.reviews-table', ReviewsTable::class);
        Livewire::component('admin.catalog.sub-categories-table', SubCategoriesTable::class);
        Livewire::component('storefront.shop-filters', ShopFilters::class);

        // Both admin screens edit the same table. Each URL finds only its own
        // level, so an id from the other screen is a 404.
        Route::bind('category', fn (string $id): Category => Category::query()
            ->whereNull('parent_id')->findOrFail((int) $id));
        Route::bind('subCategory', fn (string $id): Category => Category::query()
            ->whereNotNull('parent_id')->findOrFail((int) $id));
    }
}
