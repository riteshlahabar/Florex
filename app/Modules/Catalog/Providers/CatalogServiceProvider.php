<?php

declare(strict_types=1);

namespace Florex\Catalog\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Http\Livewire\Admin\CategoriesTable;
use Florex\Catalog\Http\Livewire\Admin\ColoursTable;
use Florex\Catalog\Http\Livewire\Admin\InventoryReport;
use Florex\Catalog\Http\Livewire\Admin\ProductsTable;
use Florex\Catalog\Http\Livewire\Admin\QuestionsTable;
use Florex\Catalog\Http\Livewire\Admin\ReportsTable;
use Florex\Catalog\Http\Livewire\Admin\ReviewsTable;
use Florex\Catalog\Http\Livewire\Admin\StockMovementsTable;
use Florex\Catalog\Http\Livewire\Admin\StockTable;
use Florex\Catalog\Http\Livewire\Storefront\ShopFilters;
use Florex\Catalog\Support\StockLevels;
use Florex\Catalog\View\Components\DisplayPrice;
use Florex\Catalog\View\Components\LowStock;
use Florex\Catalog\View\Components\ProductQuestions;
use Florex\Catalog\View\Components\ReviewForm;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

class CatalogServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Catalog';

    public function register(): void
    {
        parent::register();

        // One per request: it keeps the low-stock setting it read.
        $this->app->scoped(StockLevels::class);
    }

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
        Livewire::component('admin.catalog.questions-table', QuestionsTable::class);
        Livewire::component('admin.catalog.reports-table', ReportsTable::class);
        Livewire::component('admin.catalog.reviews-table', ReviewsTable::class);
        Livewire::component('admin.catalog.stock-table', StockTable::class);
        Livewire::component('admin.reports.inventory', InventoryReport::class);
        Livewire::component('admin.catalog.stock-movements-table', StockMovementsTable::class);
        Livewire::component('storefront.shop-filters', ShopFilters::class);

        // Class-based so the price Action is constructor-injected, not
        // resolved with app() inside the view.
        Blade::component('product.display-price', DisplayPrice::class);
        Blade::component('product.questions', ProductQuestions::class);
        Blade::component('product.review-form', ReviewForm::class);
        Blade::component('product.low-stock', LowStock::class);
    }
}
