<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Admin\Models\AdminUser;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\NotificationLog;
use Florex\Notifications\Models\ScheduledNotification;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderCancelled;
use Florex\Orders\Events\OrderConfirmed;
use Florex\Orders\Events\OrderRejected;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\Event;

/**
 * The listeners that hang Phase 5 off the Orders module's events.
 *
 * Two of these are the business case for the whole module:
 *
 * - **Rule 5 acceptance.** The customer is told when the order is confirmed.
 * - **The paid-order alert.** A payment confirms its order with nobody at
 *   FLOREX watching, so staff are emailed that there is one to start.
 */
class OrderEventNotificationsTest extends NotificationTestCase
{
    public function test_a_verified_payment_alerts_operations_once(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('queue@florex.test');
        $order = Order::factory()->create();

        // The client return and the webhook can both report the payment.
        app(MarkOrderPaidAction::class)->handle($order);
        app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(1, NotificationLog::query()
            ->where('event', NotificationEvent::AdminPaymentReceived->value)
            ->where('order_id', $order->id)
            ->whereNull('notifiable_id')
            ->count());
    }

    public function test_an_order_an_admin_confirmed_raises_no_alert(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('queue@florex.test');
        $order = Order::factory()->awaitingConfirmation()->create();

        app(ConfirmOrderAction::class)->handle($order, AdminUser::factory()->manager()->create()->id);

        $this->assertDatabaseMissing('notification_logs', ['event' => NotificationEvent::AdminPaymentReceived->value]);
    }

    public function test_confirming_an_order_notifies_and_schedules_the_reminder(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderConfirmed($order));

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OrderConfirmed->value,
            'order_id' => $order->id,
        ]);

        // Confirmation is the right moment to schedule: at placement it would
        // need cancelling for every rejected order, and any later it would miss
        // orders confirmed close to their delivery date.
        $this->assertDatabaseHas('scheduled_notifications', [
            'event' => NotificationEvent::DeliveryReminder->value,
            'order_id' => $order->id,
        ]);
    }

    public function test_rejecting_an_order_tells_the_customer_why(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderConfirmed($order));
        Event::dispatch(new OrderRejected($order, 'The variety is out of season.'));

        $body = $order->user->notifications()
            ->where('type', NotificationEvent::OrderRejected->value)
            ->sole()
            ->data['body'];

        // This is the notification it is least acceptable to lose: the customer
        // has been charged and refunded, and a silent refund is a support call.
        $this->assertStringContainsString('The variety is out of season.', $body);
    }

    public function test_rejecting_an_order_cancels_its_pending_reminder(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderConfirmed($order));
        Event::dispatch(new OrderRejected($order, 'Out of stock.'));

        $this->assertNotNull(ScheduledNotification::query()->sole()->cancelled_at);
    }

    public function test_cancelling_an_order_cancels_its_pending_reminder(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderConfirmed($order));
        Event::dispatch(new OrderCancelled($order, 'Changed my mind.'));

        // A cancelled order that still reminds the customer to expect flowers
        // tomorrow is the exact failure the scheduled table exists to prevent.
        $this->assertNotNull(ScheduledNotification::query()->sole()->cancelled_at);
        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OrderCancelled->value,
            'order_id' => $order->id,
        ]);
    }

    public function test_dispatch_notifies_the_customer(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderStatusAdvanced(
            $order,
            OrderStatus::Packed,
            OrderStatus::Dispatched,
        ));

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::OrderOutForDelivery->value,
            'order_id' => $order->id,
        ]);
    }

    public function test_delivery_notifies_and_asks_for_a_review(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderStatusAdvanced(
            $order,
            OrderStatus::Dispatched,
            OrderStatus::Delivered,
        ));

        // Two notifications, not one appended to the other: the review request
        // has its own template, channels and idempotency key.
        foreach ([NotificationEvent::OrderDelivered, NotificationEvent::ReviewRequest] as $event) {
            $this->assertDatabaseHas('notification_logs', [
                'event' => $event->value,
                'order_id' => $order->id,
            ]);
        }
    }

    public function test_an_internal_step_does_not_notify_the_customer(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderStatusAdvanced(
            $order,
            OrderStatus::Confirmed,
            OrderStatus::Processing,
        ));

        // `processing` changes nothing the customer can act on, and a message
        // per internal step trains people to ignore the ones that matter.
        $this->assertDatabaseCount('notification_logs', 0);
    }
}
