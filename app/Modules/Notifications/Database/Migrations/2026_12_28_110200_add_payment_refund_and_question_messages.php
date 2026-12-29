<?php

declare(strict_types=1);

use Florex\Notifications\Database\Seeders\NotificationTemplateCopy;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Florex\Notifications\Repositories\NotificationTemplateRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Point 23, for a shop that is already set up: the messages it does not have
 * yet, and the shipped payment wording, which told a paid customer to wait for
 * stock and a failed payment to start again from the cart. Wording somebody
 * changed is left alone. A fresh install gets all of it from the seeder.
 */
return new class extends Migration
{
    /** @var array<string, string> event => the body it shipped with */
    private const array OLD_BODIES = [
        'payment.success' => 'We have received {{ total }} for order {{ order_number }}. FLOREX is confirming stock and will be in touch shortly.',
        'payment.failed' => 'The payment for order {{ order_number }} did not complete, so the order has not been placed. Nothing has been charged. Please try again from your cart.',
        'admin.payment.received' => 'A payment of {{ total }} was received for order {{ order_number }}.',
    ];

    /** @var array<int, string> */
    private const array NEW_EVENTS = [
        'order.processing', 'refund.requested', 'refund.failed', 'question.answered',
        'admin.order.cancelled', 'admin.order.cancellation_requested', 'admin.refund.failed',
        'admin.question.pending', 'admin.content.reported',
    ];

    public function up(): void
    {
        if (! DB::table('notification_templates')->exists()) {
            return;
        }

        $copy = NotificationTemplateCopy::all();

        foreach (self::OLD_BODIES as $event => $body) {
            DB::table('notification_templates')
                ->where('event', $event)
                ->where('body', $body)
                ->update([...$copy[$event], 'updated_at' => now()]);
        }

        (new NotificationTemplateSeeder)->addMissing();
        app(NotificationTemplateRepository::class)->forget();
    }

    public function down(): void
    {
        DB::table('notification_templates')->whereIn('event', self::NEW_EVENTS)->delete();
        app(NotificationTemplateRepository::class)->forget();
    }
};
