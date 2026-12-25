<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The stock history: one row for each change of a variant's stock or reserved
 * stock. Rows are only ever added.
 *
 * Every variant that already has stock gets an `opening` row with the figures of
 * today, so its changes add up to what it holds. No stock figure is changed. Run
 * it in maintenance mode: an order placed while it runs could be missed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            // No foreign key: the history outlives a deleted variant, and placing
            // an order has nothing more to check. The SKU is the one it had then.
            $table->unsignedBigInteger('product_variant_id');
            $table->string('sku');
            $table->string('type', 20);
            $table->integer('stock_change');
            $table->integer('reserved_change');
            $table->unsignedInteger('stock_after');
            $table->unsignedInteger('reserved_after');
            $table->string('reason')->nullable();
            $table->string('remarks', 500)->nullable();
            $table->string('order_number', 20)->nullable();
            // Null: an order or a server command did it. Restricted, so a person
            // named here cannot be deleted.
            $table->foreignId('admin_user_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['product_variant_id', 'id']);
            $table->index(['type', 'created_at']);
            $table->index('created_at');
        });

        DB::table('stock_movements')->insertUsing(
            [
                'product_variant_id', 'sku', 'type', 'stock_change', 'reserved_change',
                'stock_after', 'reserved_after', 'reason', 'created_at',
            ],
            DB::table('product_variants')
                ->where(fn ($held) => $held->where('stock', '>', 0)->orWhere('reserved_stock', '>', 0))
                ->orderBy('id')
                ->select(['id', 'sku'])
                ->selectRaw('?', ['opening'])
                ->addSelect(['stock as stock_change', 'reserved_stock as reserved_change', 'stock', 'reserved_stock'])
                ->selectRaw('?, ?', ['Stock when the history started', now()->format('Y-m-d H:i:s')]),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
