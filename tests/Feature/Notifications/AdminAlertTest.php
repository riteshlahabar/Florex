<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\NotificationLog;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Models\Order;

/**
 * Operations alerts.
 *
 * Recipients are an admin-configured setting rather than a role on a user
 * table, so the alert keeps working however staff accounts end up modelled -
 * and FLOREX staff are not customers, so there is no in-app centre or handset
 * to reach them on.
 */
class AdminAlertTest extends NotificationTestCase
{
    public function test_an_alert_goes_to_every_configured_address(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test, queue@florex.test');

        $this->assertSame(2, $this->alert());
        $this->assertDatabaseCount('notification_logs', 2);
    }

    public function test_a_malformed_address_is_dropped_rather_than_attempted(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test, not-an-email, queue@florex.test');

        $this->assertSame(2, $this->alert());
    }

    public function test_a_duplicated_address_is_alerted_once(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test, ops@florex.test');

        $this->assertSame(1, $this->alert());
    }

    public function test_no_configured_address_means_no_alert(): void
    {
        $this->seedTemplates();

        // A configuration gap, not an error - the order itself is unaffected,
        // and a placeholder address would make an unattended queue look
        // attended, which is worse than sending nothing.
        $this->assertSame(0, $this->alert());
        $this->assertDatabaseCount('notification_logs', 0);
    }

    public function test_an_alert_reaches_mail_only(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test');

        $this->alert();

        // Staff have no registered handset and no in-app centre, so mail is the
        // only channel the matrix enables for an admin event.
        $this->assertSame(
            [NotificationChannel::Mail->value],
            NotificationLog::query()
                ->pluck('channel')
                ->map(fn ($channel) => $channel instanceof NotificationChannel ? $channel->value : $channel)
                ->unique()
                ->values()
                ->all(),
        );
    }

    public function test_an_alert_is_logged_without_a_notifiable(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test');

        $this->alert();

        // An operations recipient is an email address, not a User row, which is
        // why both notifiable columns are nullable.
        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::AdminOrderAwaitingConfirmation->value,
            'notifiable_type' => null,
            'notifiable_id' => null,
        ]);
    }

    public function test_the_same_alert_is_not_sent_twice(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test');

        $order = Order::factory()->awaitingConfirmation()->create();

        $this->alert($order);
        $this->alert($order);

        $this->assertDatabaseCount('notification_logs', 1);
    }

    private function alert(?Order $order = null): int
    {
        $order ??= Order::factory()->awaitingConfirmation()->create();

        return app(SendAdminAlertAction::class)->handle(
            NotificationEvent::AdminOrderAwaitingConfirmation,
            OrderNotificationContext::variables($order),
            (int) $order->getKey(),
        );
    }
}
