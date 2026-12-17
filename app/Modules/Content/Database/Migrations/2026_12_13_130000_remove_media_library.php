<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The central media library is removed: each module now uploads and owns its
 * own images (App\Support\Images\ImageStore).
 *
 * Only the `media` catalogue table goes. The image files themselves stay on
 * disk and every product, category, banner, offer and setting keeps the path it
 * already stores, so nothing on the shop changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('media');
    }

    public function down(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('disk', 32)->default('media');
            $table->string('mime', 64);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();
        });
    }
};
