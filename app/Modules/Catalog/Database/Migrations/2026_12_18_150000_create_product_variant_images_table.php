<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A variant gets up to five photos instead of one (owner, 18-12-2026).
 *
 * `product_variant_images` holds them in order. Each existing
 * `product_variants.image` becomes its variant's first photo, then the column
 * goes. down() puts the column back and copies each variant's first photo into
 * it; any second to fifth photo is lost on the way down.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variant_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_variant_id', 'sort_order']);
        });

        if (Schema::hasColumn('product_variants', 'image')) {
            DB::table('product_variant_images')->insertUsing(
                ['product_variant_id', 'path', 'sort_order', 'created_at', 'updated_at'],
                DB::table('product_variants')
                    ->whereNotNull('image')
                    ->where('image', '<>', '')
                    ->select(['id', 'image', DB::raw('0'), 'updated_at', 'updated_at']),
            );

            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('image')->nullable()->after('sku');
        });

        $first = DB::table('product_variant_images')
            ->orderBy('product_variant_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['product_variant_id', 'path'])
            ->unique('product_variant_id');

        foreach ($first as $photo) {
            DB::table('product_variants')->where('id', $photo->product_variant_id)->update(['image' => $photo->path]);
        }

        Schema::drop('product_variant_images');
    }
};
