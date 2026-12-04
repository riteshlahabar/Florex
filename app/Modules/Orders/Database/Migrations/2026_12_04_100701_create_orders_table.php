<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The delivery address is snapshotted onto the order: if the customer later
 * edits or deletes that address, order history must not change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 32);
            $table->string('payment_status', 16);

            $table->unsignedBigInteger('subtotal_paise');
            $table->unsignedBigInteger('discount_paise')->default(0);
            $table->unsignedBigInteger('delivery_charge_paise')->default(0);
            $table->unsignedBigInteger('tax_paise')->default(0);
            $table->unsignedBigInteger('total_paise');
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();

            $table->date('delivery_date');
            $table->foreignId('delivery_slot_id')->constrained()->restrictOnDelete();

            $table->string('recipient_name');
            $table->string('recipient_phone', 15);
            $table->string('pincode', 6);
            $table->string('area');
            $table->string('landmark')->nullable();
            $table->text('full_address');
            $table->text('special_instructions')->nullable();

            $table->timestamp('placed_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'placed_at']);
            $table->index(['user_id', 'placed_at']);
            $table->index(['delivery_date', 'delivery_slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
