<?php

use Florex\Content\Repositories\FaqRepository;
use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every order is prepaid online (decision D22), so customers no longer read
 * about cash on delivery at all, not even that it is not offered. Only texts
 * still exactly as FLOREX shipped them change; the owner's own are left alone.
 */
return new class extends Migration
{
    private const array SHIPPED_NOTICES = [
        'Online prepaid orders only. Cash on Delivery is not available.',
        'Pay online, or choose cash on delivery - cash orders are confirmed by FLOREX first.',
    ];

    private const string NOTICE = 'Online prepaid orders only.';

    private const string SHIPPED_FAQ = 'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.';

    private const string FAQ = 'Checkout accepts online prepaid payments only - UPI, credit or debit card and net banking.';

    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'checkout.prepaid_notice')
            ->whereIn('value', self::SHIPPED_NOTICES)
            ->update(['value' => self::NOTICE, 'updated_at' => now()]);

        DB::table('faqs')
            ->where('answer', self::SHIPPED_FAQ)
            ->update(['answer' => self::FAQ, 'updated_at' => now()]);

        app(SettingsRepository::class)->forget();
        app(FaqRepository::class)->forget();
    }

    /** Wording only: there is nothing to undo. */
    public function down(): void {}
};
