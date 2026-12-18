<?php

use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Contact details join the Company profile (the `brand` group). Only the
 * group moves: the keys stay `contact.*`, because the footer, the contact
 * page, the API and the app read them by key, and their values come along
 * untouched. The address keys were already the standard format.
 *
 * `contact.map_embed` is dropped - nothing ever showed it. The contact page's
 * delivery-area line and the contact form's topics stay in `contact`, a group
 * the admin no longer shows.
 */
return new class extends Migration
{
    private const array MOVED = [
        'contact.phone', 'contact.email', 'contact.whatsapp',
        'contact.address', 'contact.area', 'contact.city', 'contact.landmark',
        'contact.district', 'contact.state', 'contact.pincode',
    ];

    public function up(): void
    {
        DB::table('settings')->whereIn('key', self::MOVED)->update(['group' => 'brand', 'updated_at' => now()]);
        DB::table('settings')->where('key', 'contact.map_embed')->delete();

        app(SettingsRepository::class)->forget();
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::MOVED)->update(['group' => 'contact', 'updated_at' => now()]);

        if (DB::table('settings')->where('key', 'contact.map_embed')->doesntExist()) {
            DB::table('settings')->insert([
                'key' => 'contact.map_embed', 'value' => null, 'group' => 'contact', 'type' => 'text',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(SettingsRepository::class)->forget();
    }
};
