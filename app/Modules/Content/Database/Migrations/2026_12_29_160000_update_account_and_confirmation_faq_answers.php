<?php

use Florex\Content\Repositories\FaqRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three FAQ answers still described how FLOREX worked before customers signed
 * in on WhatsApp (decision D20), waited for approval (D21) and had their
 * payment confirm the order (D22). Only answers still exactly as FLOREX
 * shipped them change; the owner's own are left alone.
 */
return new class extends Migration
{
    /** Shipped answer => what it says now. */
    private const array ANSWERS = [
        'Yes. Product prices are visible to everyone, including visitors who are not signed in.' => self::PRICES,
        'Enter your mobile number and verify the one-time password sent to it. FLOREX has no passwords - your verified phone number is your account.' => self::ACCOUNT,
        'Enter your email address and verify the one-time code we email to it. FLOREX has no passwords - your verified email address is your account.' => self::ACCOUNT,
        'Payment places your order with FLOREX, and our team then confirms final stock and date availability before accepting it. You are told as soon as the order is confirmed.' => self::CONFIRMED,
    ];

    private const string PRICES = 'No. Sign in with your mobile number first. Prices are shown once FLOREX has approved your account.';

    private const string ACCOUNT = 'Fill in your mobile number, name, email address and account type, then enter the one-time code we send you on WhatsApp. FLOREX has no passwords - your verified mobile number is your account. FLOREX then approves your account before you can see prices and order.';

    private const string CONFIRMED = 'Your order is confirmed as soon as your online payment is verified. You are told as soon as the order is confirmed.';

    public function up(): void
    {
        foreach (self::ANSWERS as $shipped => $answer) {
            DB::table('faqs')
                ->where('answer', $shipped)
                ->update(['answer' => $answer, 'updated_at' => now()]);
        }

        app(FaqRepository::class)->forget();
    }

    /** Wording only: there is nothing to undo. */
    public function down(): void {}
};
