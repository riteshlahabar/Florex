<?php

use Florex\Customers\Support\MobileNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Decision D20: customers sign in with a mobile number and a code sent on
 * WhatsApp, not with an email address.
 *
 * `users.phone` is already unique; it stays nullable because customers from
 * before this change may never have given one. The email stays required and
 * unique, as a contact. Sign-up also asks whether the customer is a business.
 *
 * Codes live for minutes, so the ones already issued are dropped, not converted.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('email_otps')->delete();

        Schema::rename('email_otps', 'phone_otps');

        Schema::table('phone_otps', function (Blueprint $table): void {
            $table->renameColumn('email', 'phone');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('customer_type', 20)->default('individual')->after('phone');
            $table->string('business_name', 150)->nullable()->after('customer_type');
            $table->string('gstin', 15)->nullable()->after('business_name');
        });

        $this->normalisePhones();

        DB::table('settings')->whereIn('key', ['otp.email_subject', 'otp.email_body'])->delete();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['customer_type', 'business_name', 'gstin']);
        });

        DB::table('phone_otps')->delete();

        Schema::table('phone_otps', function (Blueprint $table): void {
            $table->renameColumn('phone', 'email');
        });

        Schema::rename('phone_otps', 'email_otps');
    }

    /**
     * A number saved as +91... would no longer find its account. One that would
     * then clash with another customer's is left as it is, for staff to settle.
     */
    private function normalisePhones(): void
    {
        foreach (DB::table('users')->whereNotNull('phone')->pluck('phone', 'id') as $id => $phone) {
            $normalised = MobileNumber::normalise($phone);

            if ($normalised !== $phone && ! DB::table('users')->where('phone', $normalised)->exists()) {
                DB::table('users')->where('id', $id)->update(['phone' => $normalised]);
            }
        }
    }
};
