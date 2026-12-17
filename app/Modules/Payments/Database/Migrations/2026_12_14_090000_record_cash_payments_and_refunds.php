<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cash on delivery joins the payment history.
 *
 * - payments.razorpay_order_id becomes nullable: a cash collection is a
 *   payment row with method "cash" and no Razorpay ids.
 * - refunds.method (razorpay / cash) and refunds.processed_by (the admin who
 *   recorded a cash refund as completed), next to the existing amount and
 *   processed_at - so every refund keeps its amount, date, method and admin.
 *   Existing refunds were all Razorpay requests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('razorpay_order_id')->nullable()->change();
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->string('method', 16)->default('razorpay')->after('razorpay_refund_id');
            $table->foreignId('processed_by')->nullable()->after('processed_at')
                ->constrained('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('processed_by');
            $table->dropColumn('method');
        });
    }
};
