<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - payment_method: razorpay or cod. Every existing order was paid online.
 * - house_number, street, city, state: the structured delivery address, kept
 *   as a snapshot like the other recipient columns. Older orders keep only
 *   full_address, which every order still carries.
 * - cancellation_requested_at / _reason: a customer's request to cancel once
 *   work has started, waiting for an admin.
 * - settings: COD on/off, COD approval window (30 min), minimum order amount
 *   and free-delivery threshold (both 0 = off).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 16)->default('razorpay')->after('payment_status');
            $table->string('house_number', 60)->nullable()->after('recipient_phone');
            $table->string('street', 160)->nullable()->after('house_number');
            $table->string('city', 60)->nullable()->after('landmark');
            $table->string('state', 60)->nullable()->after('city');
            $table->timestamp('cancellation_requested_at')->nullable()->after('cancelled_at');
            $table->text('cancellation_request_reason')->nullable()->after('cancellation_requested_at');
            $table->index(['status', 'payment_method', 'placed_at']);
        });

        // New admin settings, added only where missing so nothing an admin
        // already set is overwritten. Money in paise, like every other amount.
        $now = now();
        $settings = [
            ['checkout.cod_enabled', '1', 'checkout', 'boolean'],
            ['orders.cod_approval_minutes', '30', 'orders', 'integer'],
            ['orders.minimum_order_paise', '0', 'orders', 'integer'],
            ['delivery.free_delivery_threshold_paise', '0', 'delivery', 'integer'],
        ];

        foreach ($settings as [$key, $value, $group, $type]) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => $group, 'type' => $type,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'payment_method', 'placed_at']);
            $table->dropColumn([
                'payment_method', 'house_number', 'street', 'city', 'state',
                'cancellation_requested_at', 'cancellation_request_reason',
            ]);
        });
    }
};
