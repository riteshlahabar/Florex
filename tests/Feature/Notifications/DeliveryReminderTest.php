<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Notifications\Actions\CancelScheduledNotificationsAction;
use Florex\Notifications\Actions\DispatchDueNotificationsAction;
use Florex\Notifications\Actions\ScheduleDeliveryReminderAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\ScheduledNotification;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\Date;

/**
 * The day-before delivery reminder.
 *
 * FLOREX is an advance pre-booking business, so this is the single most
 * valuable notification in the system. Two things are easy to get wrong and
 * both are pinned here: the hour is **IST**, and a cancelled order must never
 * remind anybody.
 */
class DeliveryReminderTest extends NotificationTestCase
{
    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    public function test_a_reminder_is_scheduled_for_the_day_before_at_the_configured_ist_hour(): void
    {
        $this->setReminderHour(18);

        $order = Order::factory()->confirmed()->create([
            'delivery_date' => Dates::today()->addDays(5)->format('Y-m-d'),
        ]);

        $scheduled = app(ScheduleDeliveryReminderAction::class)->handle($order);

        $this->assertInstanceOf(ScheduledNotification::class, $scheduled);
        $this->assertSame(NotificationEvent::DeliveryReminder->value, $scheduled->event);

        // Stored UTC, read back as IST - 18:00 the day before the delivery
        // date, not 18:00 UTC, which would land at 23:30 IST on the same day.
        $sendAtIst = Dates::ist($scheduled->send_at);

        $this->assertSame(
            Dates::today()->addDays(4)->format('d-m-Y'),
            $sendAtIst->format('d-m-Y'),
        );
        $this->assertSame('18:00', $sendAtIst->format('H:i'));
    }

    public function test_the_reminder_hour_is_an_admin_setting(): void
    {
        $this->setReminderHour(9);

        $order = Order::factory()->confirmed()->create([
            'delivery_date' => Dates::today()->addDays(5)->format('Y-m-d'),
        ]);

        $scheduled = app(ScheduleDeliveryReminderAction::class)->handle($order);

        $this->assertSame('09:00', Dates::ist($scheduled?->send_at)->format('H:i'));
    }

    public function test_scheduling_twice_does_not_create_two_reminders(): void
    {
        $order = Order::factory()->confirmed()->create();

        app(ScheduleDeliveryReminderAction::class)->handle($order);
        app(ScheduleDeliveryReminderAction::class)->handle($order);

        $this->assertDatabaseCount('scheduled_notifications', 1);
    }

    public function test_a_delivery_too_close_to_remind_about_gets_no_reminder(): void
    {
        // Rule 1's lead time normally prevents this, but an admin shortening
        // the lead time must not blast reminders for orders already in flight.
        $order = Order::factory()->confirmed()->create([
            'delivery_date' => Dates::today()->format('Y-m-d'),
        ]);

        $this->assertNull(app(ScheduleDeliveryReminderAction::class)->handle($order));
        $this->assertDatabaseCount('scheduled_notifications', 0);
    }

    public function test_cancelling_an_order_cancels_its_pending_reminder(): void
    {
        $order = Order::factory()->confirmed()->create();

        app(ScheduleDeliveryReminderAction::class)->handle($order);

        $cancelled = app(CancelScheduledNotificationsAction::class)->handle($order);

        $this->assertSame(1, $cancelled);
        $this->assertNotNull(ScheduledNotification::query()->sole()->cancelled_at);
    }

    public function test_a_due_reminder_is_dispatched_and_marked_sent(): void
    {
        $this->seedTemplates();

        $order = Order::factory()->confirmed()->create();
        $scheduled = app(ScheduleDeliveryReminderAction::class)->handle($order);

        Date::setTestNow(CarbonImmutable::parse($scheduled?->send_at)->addMinute());

        $this->assertSame(1, app(DispatchDueNotificationsAction::class)->handle());

        $this->assertNotNull($scheduled?->fresh()->sent_at);
        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::DeliveryReminder->value,
            'order_id' => $order->id,
        ]);
    }

    public function test_a_reminder_that_is_not_yet_due_is_left_alone(): void
    {
        $this->seedTemplates();

        $order = Order::factory()->confirmed()->create();
        app(ScheduleDeliveryReminderAction::class)->handle($order);

        $this->assertSame(0, app(DispatchDueNotificationsAction::class)->handle());
        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_a_cancelled_reminder_is_never_dispatched(): void
    {
        $this->seedTemplates();

        $order = Order::factory()->confirmed()->create();
        $scheduled = app(ScheduleDeliveryReminderAction::class)->handle($order);
        app(CancelScheduledNotificationsAction::class)->handle($order);

        Date::setTestNow(CarbonImmutable::parse($scheduled?->send_at)->addMinute());

        $this->assertSame(0, app(DispatchDueNotificationsAction::class)->handle());
        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_an_order_that_left_a_deliverable_state_is_skipped_on_dispatch(): void
    {
        $this->seedTemplates();

        $order = Order::factory()->confirmed()->create();
        $scheduled = app(ScheduleDeliveryReminderAction::class)->handle($order);

        // The row survives - cancellation racing a long queue run is exactly
        // the case this second guard exists for.
        $order->forceFill(['status' => OrderStatus::Cancelled])->save();

        Date::setTestNow(CarbonImmutable::parse($scheduled?->send_at)->addMinute());

        $this->assertSame(0, app(DispatchDueNotificationsAction::class)->handle());
        $this->assertDatabaseCount('notification_logs', 0);

        // Still marked sent, so a skipped row is not retried forever.
        $this->assertNotNull($scheduled?->fresh()->sent_at);
    }

    public function test_dispatching_twice_cannot_send_two_reminders(): void
    {
        $this->seedTemplates();

        $order = Order::factory()->confirmed()->create();
        $scheduled = app(ScheduleDeliveryReminderAction::class)->handle($order);

        Date::setTestNow(CarbonImmutable::parse($scheduled?->send_at)->addMinute());

        app(DispatchDueNotificationsAction::class)->handle();
        app(DispatchDueNotificationsAction::class)->handle();

        $this->assertSame(1, $order->user->notifications()->count());
    }

    public function test_the_scheduler_command_runs(): void
    {
        $this->artisan('florex:notifications:dispatch-due')
            ->expectsOutputToContain('Nothing was due.')
            ->assertSuccessful();
    }

    private function setReminderHour(int $hour): void
    {
        Setting::query()->updateOrCreate(
            ['key' => ScheduleDeliveryReminderAction::HOUR_SETTING],
            ['value' => (string) $hour, 'group' => 'notifications', 'type' => SettingType::Integer],
        );

        app(SettingsRepository::class)->forget();
    }
}
