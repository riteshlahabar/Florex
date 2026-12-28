<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a flower is (type, variety, grade), the three shop labels, the archive
 * mark and the sale schedule. Every default leaves an existing product exactly
 * as it was: no label, not archived, no schedule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('flower_type', 80)->nullable()->after('contains');
            $table->string('variety', 80)->nullable()->after('flower_type');
            $table->string('grade', 40)->nullable()->after('variety');
            $table->boolean('is_seasonal')->default(false)->after('is_featured');
            $table->boolean('is_popular')->default(false)->after('is_seasonal');
            $table->boolean('is_best_selling')->default(false)->after('is_popular');
            // On sale from and until, both optional.
            $table->dateTime('available_from')->nullable()->after('is_active');
            $table->dateTime('available_until')->nullable()->after('available_from');
            $table->timestamp('archived_at')->nullable()->after('available_until')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn([
                'flower_type', 'variety', 'grade', 'is_seasonal', 'is_popular', 'is_best_selling',
                'available_from', 'available_until', 'archived_at',
            ]);
        });
    }
};
