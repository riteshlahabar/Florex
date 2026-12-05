<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\ScheduledNotification;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderAwaitingConfirmation;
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
 * - **Rule 5 acceptance.** A paid order is not a sale until a human at FLOREX
 *   accepts it, so the customer has to be told it was *received* and then told
 *   again when it is confirmed or rejected.
 * - **The confirmation-queue alert.** An unattended queue is paying customers
 *   waiting, and until this alert existed nothing told anyone an order was
 *   there except opening the admin page.
 */
class OrderEventNotificationsTest extends NotificationTestCase
{
    public function test_an_order_awaiting_confirmation_tells_the_customer_it_was_received(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->awaitingConfirmation()->create();

        Event::dispatch(new OrderAwaitingConfirmation($order));

        $row = $order->user->notifications()->sole();

        // "Received", never "confirmed" - rule 5 means it is not a sale yet.
        $this->assertSame(NotificationEvent::OrderPlaced->value, $row->data['event']);
        $this->assertStringNotContainsStringIgnoringCase('confirmed', $row->data['title']);
    }

    public function test_an_order_awaiting_confirmation_alerts_operations(): void
    {
        $this->seedTemplates();
        $this->configureAlertRecipients('queue@florex.test');

        $order = Order::factory()->awaitingConfirmation()->create();

        Event::dispatch(new OrderAwaitingConfirmation($order));

        $this->assertDatabaseHas('notification_logs', [
            'event' => NotificationEvent::AdminOrderAwaitingConfirmation->value,
            'order_id' => $order->id,
            'notifiable_id' => null,
        ]);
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

    public function test_going_out_for_delivery_notifies_the_customer(): void
    {
        $this->seedTemplates();
        $order = Order::factory()->confirmed()->create();

        Event::dispatch(new OrderStatusAdvanced(
            $order,
            OrderStatus::Preparing,
            OrderStatus::OutForDelivery,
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
            OrderStatus::OutForDelivery,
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
            OrderStatus::Preparing,
        ));

        // `preparing` changes nothing the customer can act on, and a message
        // per internal step trains people to ignore the ones that matter.
        $this->assertDatabaseCount('notification_logs', 0);
    }
}
