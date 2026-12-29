<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Customers\Models\User;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Notifications\Jobs\SendNotificationOnChannelJob;
use Florex\Notifications\Mail\TemplatedMail;
use Florex\Notifications\Models\NotificationLog;
use Florex\Notifications\Models\NotificationPreference;
use Florex\Orders\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\Support\InteractsWithWhatsAppOtp;

/**
 * Reaching the customer across channels, and what happens when one cannot be
 * reached.
 *
 * The tests that matter are the isolation ones. A FLOREX customer may have no
 * registered handset, and one from before mobile sign-in no number - and a notification about money they have already paid
 * still has to reach them on whatever is left.
 *
 * `QUEUE_CONNECTION=sync` under test, so the per-channel jobs run inline and
 * these assertions see finished log rows.
 */
class ChannelDeliveryTest extends NotificationTestCase
{
    use InteractsWithWhatsAppOtp;

    public function test_an_order_confirmation_reaches_every_seeded_channel(): void
    {
        $this->fakeWhatsApp();
        $this->seedTemplates();
        $order = Order::factory()->for($this->reachableCustomer(), 'user')->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        foreach (NotificationEvent::OrderConfirmed->defaultChannels() as $channel) {
            $this->assertDatabaseHas('notification_logs', [
                'event' => NotificationEvent::OrderConfirmed->value,
                'channel' => $channel->value,
                'order_id' => $order->id,
                'status' => NotificationLogStatus::Sent->value,
            ]);
        }
    }

    public function test_one_failing_channel_does_not_stop_the_others(): void
    {
        $this->seedTemplates();

        // No contact number, which is allowed: the email address is the
        // identity and the number is an optional delivery contact.
        $customer = User::factory()->create(['phone' => null]);
        $order = Order::factory()->for($customer, 'user')->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Sms->value,
            'status' => NotificationLogStatus::Failed->value,
        ]);

        // A failed SMS must not stop the email or the in-app row.
        foreach ([NotificationChannel::Mail, NotificationChannel::Database] as $channel) {
            $this->assertDatabaseHas('notification_logs', [
                'channel' => $channel->value,
                'status' => NotificationLogStatus::Sent->value,
            ]);
        }

        $this->assertSame(1, $order->user->notifications()->count());
    }

    public function test_a_customer_with_no_handset_fails_only_the_push_channel(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Fcm->value,
            'status' => NotificationLogStatus::Failed->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Database->value,
            'status' => NotificationLogStatus::Sent->value,
        ]);
    }

    public function test_a_failed_channel_is_recorded_with_its_reason(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // The log is the audit trail for whether the customer was actually
        // told, which is what matters when an order was rejected and refunded.
        $failed = NotificationLog::query()
            ->where('channel', NotificationChannel::Fcm->value)
            ->sole();

        $this->assertNotNull($failed->error);
        $this->assertNull($failed->sent_at);
    }

    public function test_one_job_is_queued_per_channel(): void
    {
        $this->seedTemplates();
        Queue::fake();

        $order = Order::factory()->create();
        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // One job per channel is the isolation: a channel that throws retries
        // only itself, and never re-sends one that had already succeeded.
        Queue::assertPushed(
            SendNotificationOnChannelJob::class,
            count(NotificationEvent::OrderConfirmed->defaultChannels()),
        );
    }

    public function test_nothing_is_sent_inline_so_a_checkout_never_waits(): void
    {
        $this->seedTemplates();
        Queue::fake();

        $order = Order::factory()->create();
        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // A customer paying must never wait on an SMS gateway or an FCM round
        // trip, so no channel is touched before the queue.
        $this->assertSame(0, $order->user->notifications()->count());
    }

    public function test_mail_is_handed_to_the_mailer_addressed_to_the_customer(): void
    {
        $this->seedTemplates();
        Mail::fake();

        $order = Order::factory()->for($this->reachableCustomer(), 'user')->create();
        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        Mail::assertSent(
            TemplatedMail::class,
            fn (TemplatedMail $mail): bool => $mail->hasTo((string) $order->user->email),
        );
    }

    public function test_an_opt_out_cannot_suppress_a_transactional_notification(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->for($this->reachableCustomer(), 'user')->create();
        $this->optOutOfPromotions((int) $order->user_id);

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // The confirmation concerns money already paid, so the opt-out is not
        // consulted for it at all.
        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OrderConfirmed->value,
            'channel' => NotificationChannel::Mail->value,
            'status' => NotificationLogStatus::Sent->value,
        ]);
    }

    public function test_an_opt_out_does_suppress_a_promotional_notification(): void
    {
        $this->seedTemplates();
        $customer = $this->reachableCustomer();
        $this->optOutOfPromotions((int) $customer->getKey());

        $this->sendCampaign($customer, 'Mothers Day', 'Pre-book now for 9 May.');

        // Both of the campaign's channels are opt-in, so an opt-out leaves it
        // with nowhere to go - and no log row, because nothing was claimed.
        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_a_promotional_notification_reaches_only_a_customer_who_said_yes(): void
    {
        $this->seedTemplates();
        $customer = $this->reachableCustomer();

        $this->sendCampaign($customer, 'Mothers Day', 'Pre-book now for 9 May.');
        $this->assertDatabaseMissing('notification_logs', ['event' => NotificationEvent::OfferCampaign->value, 'status' => NotificationLogStatus::Sent->value]);

        NotificationPreference::query()->updateOrCreate(['user_id' => $customer->id], ['promotional_email' => true, 'promotional_push' => true]);
        $this->sendCampaign($customer, 'Mothers Day', 'Pre-book now for 9 May.');

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OfferCampaign->value,
            'channel' => NotificationChannel::Mail->value,
            'status' => NotificationLogStatus::Sent->value,
        ]);
    }

    /**
     * A worker killed in the middle of a campaign had left customers that
     * "Send the rest" skipped, because their key was taken without a job.
     */
    public function test_a_message_that_could_not_be_queued_is_not_taken_for_sent(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->for($this->reachableCustomer(), 'user')->create();
        config(['queue.default' => 'database']);
        Schema::rename('jobs', 'jobs_away');

        try {
            $this->sendFor(NotificationEvent::OrderConfirmed, $order);
            $this->fail('The queue took a job it could not store.');
        } catch (QueryException) {
            $this->assertSame(0, NotificationLog::query()->count());
        }

        Schema::rename('jobs_away', 'jobs');
        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $channels = count(NotificationEvent::OrderConfirmed->defaultChannels());
        $this->assertSame($channels, NotificationLog::query()->count());
        $this->assertSame($channels, DB::table('jobs')->count());
    }

    public function test_opting_out_of_one_promotional_channel_leaves_the_other(): void
    {
        $this->seedTemplates();
        $customer = $this->reachableCustomer();

        NotificationPreference::query()->create([
            'user_id' => $customer->getKey(),
            'promotional_push' => true,
            'promotional_email' => false,
        ]);

        $this->sendCampaign($customer, 'Mothers Day', 'Pre-book now for 9 May.');

        $this->assertDatabaseMissing('notification_logs', [
            'channel' => NotificationChannel::Mail->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Fcm->value,
            'status' => NotificationLogStatus::Sent->value,
        ]);
    }
}
