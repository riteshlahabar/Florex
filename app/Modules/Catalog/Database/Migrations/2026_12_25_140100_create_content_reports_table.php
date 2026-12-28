<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer's report of a review, a question or an answer. `question_id` is
 * filled for a question and for its answer; `target` says which.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_reports', function (Blueprint $table) {
            $table->id();
            $table->string('target', 16);
            $table->foreignId('review_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('product_questions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 16);
            $table->string('note', 500)->nullable();
            // What it said when it was reported: it may be edited or taken down later.
            $table->text('reported_text')->nullable();
            $table->string('status', 16)->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            // Once per customer. NULLs never clash, so each index guards its own kind.
            $table->unique(['user_id', 'review_id']);
            $table->unique(['user_id', 'question_id', 'target']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reports');
    }
};
