<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product form changes agreed on 13-12-2026.
 *
 * - products.short_description: the one-line summary on cards and the top of
 *   the product page (required on the form; existing rows stay empty until
 *   edited).
 * - products.tax_rate_bp: the product's tax rate in basis points (1800 =
 *   18%), default 0. No rate is assumed - the admin sets it.
 * - product_images.kind: main_desktop, main_mobile, gallery_desktop or
 *   gallery_mobile. Existing photos become desktop gallery photos, and each
 *   product's first photo (by order) becomes its main desktop image - the
 *   same photo the shop already used as the cover.
 * - product_variants.image: an optional photo of one variant.
 * - order_items.tax_rate_bp / tax_paise: the rate and amount actually charged
 *   on each line, so a later rate change never rewrites an old order. Existing
 *   lines were charged no tax, which the 0 defaults record truthfully.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('short_description', 500)->nullable()->after('sku');
            $table->unsignedSmallInteger('tax_rate_bp')->default(0)->after('care_instructions');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->string('kind', 16)->default('gallery_desktop')->after('path');
            $table->index(['product_id', 'kind', 'sort_order']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('image')->nullable()->after('sku');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('tax_rate_bp')->default(0)->after('line_total_paise');
            $table->unsignedBigInteger('tax_paise')->default(0)->after('tax_rate_bp');
        });

        $this->promoteCoverPhotos();
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['tax_rate_bp', 'tax_paise']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('image');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'kind', 'sort_order']);
            $table->dropColumn('kind');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['short_description', 'tax_rate_bp']);
        });
    }

    /**
     * Each product's first photo by (sort_order, id) becomes its main desktop
     * image. Row by row and idempotent: a product that already has one is
     * skipped.
     */
    private function promoteCoverPhotos(): void
    {
        $productIds = DB::table('product_images')->distinct()->pluck('product_id');

        foreach ($productIds as $productId) {
            if (DB::table('product_images')->where('product_id', $productId)->where('kind', 'main_desktop')->exists()) {
                continue;
            }

            $coverId = DB::table('product_images')
                ->where('product_id', $productId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->value('id');

            DB::table('product_images')->where('id', $coverId)->update(['kind' => 'main_desktop']);
        }
    }
};
