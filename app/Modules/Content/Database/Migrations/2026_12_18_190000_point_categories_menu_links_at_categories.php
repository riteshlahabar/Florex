<?php

use Florex\Content\Repositories\MenuRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data fix: an older seed pointed the header and footer "Categories" links at
 * /shop, so they went to the shop and "Shop Flowers" and "Categories" were
 * both highlighted there. Only rows still labelled Categories and still on
 * /shop change; a link the admin re-pointed is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu_items')->where('label', 'Categories')->where('url', '/shop')->update(['url' => '/categories']);
        app(MenuRepository::class)->forget();
    }

    public function down(): void
    {
        // The wrong link is not restored.
    }
};
