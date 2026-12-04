<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Content\Enums\SettingType;
use Florex\Content\Models\NotificationTemplate;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Enums\DevicePlatform;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Models\User;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Notifications\Jobs\SendNotificationOnChannelJob;
use Florex\Notifications\Mail\TemplatedMail;
use Florex\Notifications\Models\NotificationPreference;
use Florex\Notifications\Repositories\NotificationTemplateRepository;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

/**
 * The send path: channel resolution, template merging, idempotency and failure
 * isolation.
 *
 * `QUEUE_CONNECTION=sync` under test, so the per-channel jobs run inline and
 * these assertions see the finished log rows.
 */
class SendNotificationTest extends NotificationTestCase
{
    public function test_an_order_confirmation_reaches_every_seeded_channel(): void
    {
        $this->seedTemplates();

        // A customer reachable on all four: email is optional on a FLOREX
        // account and the factory leaves it null, so it has to be given here.
        $order = Order::factory()->for($this->reachableCustomer(), 'user')->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);

        foreach (NotificationEvent::OrderConfirmed->defaultChannels() as $channel) {
            $this->assertDatabaseHas('notification_logs', [
                'event' => NotificationEvent::OrderConfirmed->value,
                'channel' => $channel->value,
                'order_id' => $order->id,
                'status' => NotificationLogStatus::Sent->value,
            ]);
        }
    }

    public function test_the_in_app_row_carries_the_merged_copy_and_the_deep_link(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);

        $row = $order->user->notifications()->sole();

        $this->assertStringContainsString((string) $order->order_number, $row->data['title']);
        $this->assertStringContainsString($order->user->name, $row->data['body']);
        // dd-mm-yyyy, IST - a template never formats a date itself.
        $this->assertStringContainsString($order->delivery_date->format('d-m-Y'), $row->data['body']);
        $this->assertSame(
            ['type' => 'order', 'order_number' => $order->order_number],
            $row->data['action'],
        );
    }

    public function test_an_unknown_merge_variable_renders_empty_rather_than_throwing(): void
    {
        $this->seedTemplates();
        $this->editTemplate(
            NotificationEvent::OrderConfirmed,
            NotificationChannel::Database,
            'Order {{ order_number }}',
            'Hello {{ nonexistent_variable }}, your order is confirmed.',
        );

        $order = Order::factory()->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);

        // A typo an admin leaves in a template must not abort a confirmation
        // about money the customer has already paid.
        $this->assertSame(
            'Hello , your order is confirmed.',
            $order->user->notifications()->sole()->data['body'],
        );
    }

    public function test_a_resend_is_skipped_so_a_queue_retry_cannot_double_send(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);
        $this->send(NotificationEvent::OrderConfirmed, $order);

        // One log row per channel, and - the symptom a customer would actually
        // notice - one in-app row, not two.
        $this->assertSame(1, $order->user->notifications()->count());
        $this->assertDatabaseCount(
            'notification_logs',
            count(NotificationEvent::OrderConfirmed->defaultChannels()),
        );
    }

    public function test_deactivating_a_template_turns_that_channel_off(): void
    {
        $this->seedTemplates();
        $this->deactivateTemplate(NotificationEvent::OrderConfirmed, NotificationChannel::Sms);

        $order = Order::factory()->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);

        // Channel choice per event is admin-editable, and this is the whole
        // mechanism: no active row, no send, no log row.
        $this->assertDatabaseMissing('notification_logs', [
            'event' => NotificationEvent::OrderConfirmed->value,
            'channel' => NotificationChannel::Sms->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OrderConfirmed->value,
            'channel' => NotificationChannel::Mail->value,
        ]);
    }

    public function test_nothing_sends_at_all_when_no_templates_are_seeded(): void
    {
        $order = Order::factory()->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);

        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_one_failing_channel_does_not_stop_the_others(): void
    {
        $this->seedTemplates();

        // No email address. Email is optional on a FLOREX account, because the
        // phone is the identity.
        $customer = User::factory()->create(['email' => null]);
        $order = Order::factory()->for($customer, 'user')->create();

        $this->send(NotificationEvent::OrderConfirmed, $order);

        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Mail->value,
            'status' => NotificationLogStatus::Failed->value,
        ]);

        // A bounced email must not stop the SMS or the in-app row.
        foreach ([NotificationChannel::Sms, NotificationChannel::Database] as $channel) {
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

        $this->send(NotificationEvent::OrderConfirmed, $order);

        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Fcm->value,
            'status' => NotificationLogStatus::Failed->value,
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'channel' => NotificationChannel::Database->value,
            'status' => NotificationLogStatus::Sent->value,
        ]);
    }

    public function test_one_job_is_queued_per_channel(): void
    {
        $this->seedTemplates();
        Queue::fake();

        $order = Order::factory()->create();
        $this->send(NotificationEvent::OrderConfirmed, $order);

        // One job per channel is the isolation: a channel that throws retries
        // only itself, and never re-sends one that had already succeeded.
        Queue::assertPushed(
            SendNotificationOnChannelJob::class,
            count(NotificationEvent::OrderConfirmed->defaultChannels()),
        );
    }

    public function test_an_opt_out_cannot_suppress_a_transactional_notification(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();
        $this->optOut($order->user_id);

        $this->send(NotificationEvent::OrderConfirmed, $order);

        // The confirmation concerns money already paid, so the opt-out is not
        // consulted for it at all.
        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OrderConfirmed->value,
            'channel' => NotificationChannel::Mail->value,
        ]);
    }

    public function test_an_opt_out_does_suppress_a_promotional_notification(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();
        $this->optOut($order->user_id);

        $this->send(NotificationEvent::OfferCampaign, $order);

        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_mail_is_handed_to_the_mailer_addressed_to_the_customer(): void
    {
        $this->seedTemplates();
        Mail::fake();

        $order = Order::factory()->create();
        $this->send(NotificationEvent::OrderConfirmed, $order);

        Mail::assertSent(TemplatedMail::class);
        Mail::assertSent(
            TemplatedMail::class,
            fn (TemplatedMail $mail): bool => $mail->hasTo((string) $order->user->email),
        );
    }

    public function test_an_operations_alert_goes_to_the_configured_addresses_only(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test, not-an-email, queue@florex.test');

        $order = Order::factory()->awaitingConfirmation()->create();

        $queued = app(SendAdminAlertAction::class)->handle(
            NotificationEvent::AdminOrderAwaitingConfirmation,
            OrderNotificationContext::variables($order),
            (int) $order->id,
        );

        // The malformed address is dropped rather than attempted.
        $this->assertSame(2, $queued);
        $this->assertDatabaseCount('notification_logs', 2);
    }

    public function test_no_configured_address_means_no_operations_alert(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->awaitingConfirmation()->create();

        $queued = app(SendAdminAlertAction::class)->handle(
            NotificationEvent::AdminOrderAwaitingConfirmation,
            OrderNotificationContext::variables($order),
            (int) $order->id,
        );

        // A configuration gap, not an error - the order itself is unaffected.
        $this->assertSame(0, $queued);
        $this->assertDatabaseCount('notification_logs', 0);
    }

    private function send(NotificationEvent $event, Order $order): void
    {
        app(SendNotificationAction::class)->handle(
            OrderNotificationContext::for($event, $order),
        );
    }

    private function optOut(int $userId): void
    {
        NotificationPreference::query()->create([
            'user_id' => $userId,
            'promotional_push' => false,
            'promotional_email' => false,
        ]);
    }

    private function registerDevice(User $user): void
    {
        DeviceToken::query()->create([
            'user_id' => $user->getKey(),
            'token' => 'fcm-'.fake()->uuid(),
            'platform' => DevicePlatform::Android,
        ]);
    }

    private function configureAlertRecipients(string $emails): void
    {
        Setting::query()->updateOrCreate(
            ['key' => SendAdminAlertAction::RECIPIENTS_SETTING],
            ['value' => $emails, 'group' => 'notifications', 'type' => SettingType::String],
        );

        app(SettingsRepository::class)->forget();
    }

    /**
     * Replace one seeded template, the way an admin editing copy would.
     */
    private function editTemplate(
        NotificationEvent $event,
        NotificationChannel $channel,
        string $subject,
        string $body,
    ): void {
        NotificationTemplate::query()->updateOrCreate(
            ['event' => $event->value, 'channel' => $channel->value],
            ['subject' => $subject, 'body' => $body, 'is_active' => true],
        );

        app(NotificationTemplateRepository::class)->forget();
    }
}
