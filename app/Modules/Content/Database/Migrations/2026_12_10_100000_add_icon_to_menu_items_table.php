<?php

declare(strict_types=1);

use Florex\Content\Repositories\MenuRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An optional icon beside a menu link (Florex\Content\Enums\MenuIcon).
 *
 * The header links an existing install already has are given their icons here,
 * matched on where they point, so the header gains icons without re-running a
 * seeder - which would also reset any link the admin has since edited.
 */
return new class extends Migration
{
    /** @var array<string, string> url => icon */
    private const HEADER_ICONS = [
        '/' => 'home',
        '/shop' => 'shop',
        '/categories' => 'categories',
        '/offers' => 'offers',
        '/about' => 'about',
        '/contact' => 'contact',
    ];

    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('icon', 30)->nullable()->after('url');
        });

        $headerMenuId = DB::table('menus')->where('location', 'header')->value('id');

        if ($headerMenuId === null) {
            return;
        }

        foreach (self::HEADER_ICONS as $url => $icon) {
            DB::table('menu_items')
                ->where('menu_id', $headerMenuId)
                ->where('url', $url)
                ->whereNull('icon')
                ->update(['icon' => $icon]);
        }

        // The header is cached as raw rows taken before this column existed.
        app(MenuRepository::class)->forget();
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
