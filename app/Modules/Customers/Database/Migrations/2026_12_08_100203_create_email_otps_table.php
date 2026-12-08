<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The sign-in codes FLOREX emails. Decision D4: the email address is the
 * customer's identity and a code sent to it is the only proof of ownership,
 * so this table is the whole of authentication.
 *
 * The code itself is never stored - only a hash of it. A dump of this table
 * must not let anyone sign in as a customer whose code is still live, and an
 * admin reading the row must not be able to read the code either.
 *
 * Rows are kept after use rather than deleted: `consumed_at` is what makes a
 * code single-use, and the row is the only record that a sign-in code was
 * asked for at all.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_otps', function (Blueprint $table) {
            $table->id();

            // Not a foreign key: a first-time customer has no users row yet,
            // and this is the step that decides whether they get one.
            $table->string('email');

            $table->string('code_hash');
            $table->timestamp('expires_at');

            // Wrong guesses against this code. Caps brute force on a 6-digit
            // number, which is 10^6 tries - minutes of scripting, otherwise.
            $table->unsignedTinyInteger('attempts')->default(0);

            // Set the moment the code is accepted, or when a newer code for
            // the same address replaces it. Either way it can never be used.
            $table->timestamp('consumed_at')->nullable();

            // Who asked. The audit trail for someone pointing the send form at
            // one address, and the key the request throttle is paired with.
            $table->string('ip', 45)->nullable();

            $table->timestamps();

            // Verification and the resend cooldown both read the newest row
            // for one address, which is this index followed by the id.
            $table->index(['email', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_otps');
    }
};
