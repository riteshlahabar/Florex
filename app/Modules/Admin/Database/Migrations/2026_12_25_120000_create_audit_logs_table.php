<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The change log: one row for each field a member of staff changed. Rows are
 * only ever added.
 *
 * The values are the words an admin reads ("₹300", "Switched off"), kept as they
 * were on the day. They are never read back as data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            // Null: changed by a command on the server. Restricted, so a person
            // named here cannot be deleted.
            $table->foreignId('admin_user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20);
            // The changed row's id and its name then. No foreign key: the log
            // outlives the record.
            $table->unsignedBigInteger('record_id');
            $table->string('record', 400);
            $table->string('field');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['type', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
