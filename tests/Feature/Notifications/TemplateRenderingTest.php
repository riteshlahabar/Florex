<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Content\Models\NotificationTemplate;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\NotificationLog;
use Florex\Orders\Models\Order;

/**
 * Templates, merge variables and idempotency.
 *
 * Two behaviours here are load-bearing and neither is obvious from the code:
 *
 * - **An active template row is what enables a channel.** Channel choice per
 *   event is admin-editable, so there is no channel matrix in code to assert
 *   against - deactivating a row is the whole mechanism.
 * - **An unknown merge variable renders empty.** A typo an admin leaves in a
 *   template must never abort a notification about money already paid.
 */
class TemplateRenderingTest extends NotificationTestCase
{
    public function test_the_in_app_row_carries_the_merged_copy_and_the_deep_link(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $row = $order->user->notifications()->sole();

        $this->assertStringContainsString((string) $order->order_number, $row->data['title']);
        $this->assertStringContainsString($order->user->name, $row->data['body']);
        // dd-mm-yyyy, IST - a template never formats a date itself.
        $this->assertStringContainsString($order->delivery_date->format('d-m-Y'), $row->data['body']);
        // `action` is what lets the app deep-link into the order screen, and it
        // mirrors the FCM data payload so both taps route identically.
        $this->assertSame(
            ['type' => 'order', 'order_number' => $order->order_number],
            $row->data['action'],
        );
    }

    public function test_money_is_merged_already_formatted(): void
    {
        $this->seedTemplates();
        $this->editTemplate(
            NotificationEvent::OrderConfirmed,
            NotificationChannel::Database,
            'Order {{ order_number }}',
            'Total {{ total }}',
        );

        $order = Order::factory()->create(['total_paise' => 84500]);

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // Integer paise in, Indian-grouped display out. A template does no
        // currency maths and never sees a float.
        $this->assertSame(
            'Total '.$order->total_paise->format(),
            $order->user->notifications()->sole()->data['body'],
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

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $this->assertSame(
            'Hello , your order is confirmed.',
            $order->user->notifications()->sole()->data['body'],
        );
    }

    public function test_deactivating_a_template_turns_that_channel_off(): void
    {
        $this->seedTemplates();
        $this->deactivateTemplate(NotificationEvent::OrderConfirmed, NotificationChannel::Sms);

        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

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

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_the_seeder_enables_the_documented_channel_matrix(): void
    {
        $this->seedTemplates();

        foreach (NotificationEvent::cases() as $event) {
            foreach ($event->defaultChannels() as $channel) {
                $this->assertDatabaseHas('notification_templates', [
                    'event' => $event->value,
                    'channel' => $channel->value,
                    'is_active' => true,
                ]);
            }
        }
    }

    public function test_sms_templates_carry_no_subject(): void
    {
        $this->seedTemplates();

        // SMS has no subject line and a 160-character budget has no room for a
        // repeated title, so the body is the whole message.
        $this->assertSame(0, NotificationTemplate::query()
            ->where('channel', NotificationChannel::Sms->value)
            ->whereNotNull('subject')
            ->count());
    }

    public function test_a_resend_is_skipped_so_a_queue_retry_cannot_double_send(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);
        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // One log row per channel, and - the symptom a customer would actually
        // notice - one in-app row, not two.
        $this->assertSame(1, $order->user->notifications()->count());
        $this->assertDatabaseCount(
            'notification_logs',
            count(NotificationEvent::OrderConfirmed->defaultChannels()),
        );
    }

    public function test_the_idempotency_key_is_per_channel_not_per_event(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        // Without the channel in the key the email would claim it and every
        // other channel would be skipped as a duplicate.
        $keys = NotificationLog::query()
            ->where('order_id', $order->id)
            ->pluck('idempotency_key');

        $this->assertCount(
            count(NotificationEvent::OrderConfirmed->defaultChannels()),
            $keys->unique(),
        );
    }

    public function test_two_events_for_one_order_do_not_collide(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->create();

        $this->sendFor(NotificationEvent::OrderPlaced, $order);
        $this->sendFor(NotificationEvent::OrderConfirmed, $order);

        $this->assertSame(2, $order->user->notifications()->count());
    }
}
