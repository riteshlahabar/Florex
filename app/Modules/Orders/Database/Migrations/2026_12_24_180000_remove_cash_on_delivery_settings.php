<?php

use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every order is prepaid online (decision D22): the cash on delivery switch
 * and its approval window go, and the shipped payment notice stops offering
 * cash. A notice the owner wrote is left alone. Orders, payments and refunds
 * are not touched - old COD orders stay as they are.
 */
return new class extends Migration
{
    private const string COD_NOTICE = 'Pay online, or choose cash on delivery - cash orders are confirmed by FLOREX first.';

    private const string PREPAID_NOTICE = 'Online prepaid orders only. Cash on Delivery is not available.';

    public function up(): void
    {
        DB::table('settings')->whereIn('key', ['checkout.cod_enabled', 'orders.cod_approval_minutes'])->delete();

        DB::table('settings')
            ->where('key', 'checkout.prepaid_notice')
            ->where('value', self::COD_NOTICE)
            ->update(['value' => self::PREPAID_NOTICE, 'updated_at' => now()]);

        app(SettingsRepository::class)->forget();
    }

    public function down(): void
    {
        $settings = [
            ['checkout.cod_enabled', '1', 'checkout', 'boolean'],
            ['orders.cod_approval_minutes', '30', 'orders', 'integer'],
        ];

        foreach ($settings as [$key, $value, $group, $type]) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => $group, 'type' => $type,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        app(SettingsRepository::class)->forget();
    }
};
