<?php

declare(strict_types=1);

namespace Florex\Cart\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Cart\Http\Livewire\Storefront\CartManager;
use Florex\Cart\Http\Livewire\Storefront\WishlistToggle;
use Florex\Cart\Http\View\CartCountComposer;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

class CartServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Cart';

    public function boot(): void
    {
        parent::boot();

        View::composer('components.layouts.storefront', CartCountComposer::class);

        Livewire::component('storefront.wishlist-toggle', WishlistToggle::class);
        Livewire::component('storefront.cart-manager', CartManager::class);
    }
}
