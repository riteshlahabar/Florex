<?php

declare(strict_types=1);

namespace Florex\Cart\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Cart\Http\View\CartCountComposer;
use Illuminate\Support\Facades\View;

class CartServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Cart';

    public function boot(): void
    {
        parent::boot();

        View::composer('components.layouts.storefront', CartCountComposer::class);
    }
}
