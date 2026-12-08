<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Decision D4 revised: the **email address** is the customer's identity, not
 * the phone number, and FLOREX emails the one-time code itself.
 *
 * What that means for this table:
 *
 * - `email` becomes unique and required. It was the optional field.
 * - `phone` becomes nullable. It stays unique when present - two accounts
 *   claiming one number is still wrong - but it is now a contact detail, and
 *   an order already carries the number it is delivered to.
 * - `firebase_uid` goes. Firebase no longer authenticates anyone; it is kept
 *   only for FCM push, which keys on device tokens and never on this column.
 *
 * Rows with no address are backfilled to an unroutable placeholder rather than
 * deleted. An account with orders against it must not disappear because the
 * identity column changed, and `@invalid` is reserved by RFC 6761 precisely so
 * nothing ever tries to deliver to it. Such an account cannot sign in until an
 * admin sets a real address - which is correct: nobody can prove they own it.
 */
return new class extends Migration
{
    private const PLACEHOLDER_DOMAIN = '@no-email.invalid';

    public function up(): void
    {
        DB::table('users')
            ->where(function ($query): void {
                $query->whereNull('email')->orWhere('email', '');
            })
            ->update(['email' => DB::raw("CONCAT('customer', id, '".self::PLACEHOLDER_DOMAIN."')")]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable(false)->change();
            $table->string('phone', 15)->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('email');
        });

        Schema::table('users', function (Blueprint $table): void {
            // The index has to go before the column it is on.
            $table->dropUnique(['firebase_uid']);
            $table->dropColumn('firebase_uid');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('firebase_uid')->nullable()->unique();
            $table->dropUnique(['email']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('phone', 15)->nullable(false)->change();
        });
    }
};
