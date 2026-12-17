<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schema half of separating order status from payment status.
 *
 * - `payment_status` widens to 20: `partially_refunded` is 18 characters.
 * - `expired_at` records when an unpaid order ran out its payment window,
 *   alongside the other lifecycle timestamps.
 * - Customer-facing labels for the new statuses are added only where missing,
 *   so wording an admin has already edited is never overwritten. Labels for
 *   retired statuses stay: old history rows still display with them.
 *
 * Existing order rows are NOT rewritten here. That is the separate, reviewable
 * `florex:orders:separate-statuses` command, which has a --dry-run.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private array $labels = [
        'processing' => 'Processing',
        'packed' => 'Packed',
        'dispatched' => 'Dispatched',
        'expired' => 'Payment not completed',
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->change();
            $table->timestamp('expired_at')->nullable()->after('delivered_at');
        });

        $now = now();

        foreach ($this->labels as $status => $label) {
            $key = "orders.status_label.{$status}";

            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $label,
                    'group' => 'orders',
                    'type' => 'string',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $windowKey = 'orders.payment_window_minutes';

        if (DB::table('settings')->where('key', $windowKey)->doesntExist()) {
            DB::table('settings')->insert([
                'key' => $windowKey,
                'value' => '15',
                'group' => 'orders',
                'type' => 'integer',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Drops the column only. Narrowing payment_status back to 16 would fail
     * once any row holds partially_refunded, and the label rows are harmless.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('expired_at');
        });
    }
};
