<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One address structure everywhere: recipient name, mobile, house/flat,
 * building/street, area, landmark, city, state, PIN. full_address stays and is
 * composed from the parts, so existing saved addresses and older app versions
 * keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('house_number', 60)->nullable()->after('recipient_phone');
            $table->string('street', 160)->nullable()->after('house_number');
            $table->string('city', 60)->nullable()->after('landmark');
            $table->string('state', 60)->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn(['house_number', 'street', 'city', 'state']);
        });
    }
};
