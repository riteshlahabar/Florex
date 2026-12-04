# Notifications - Actions and Event Map

## Customer event map

| Event | Push | Email | SMS |
|---|---|---|---|
| `order.placed` - awaiting confirmation | yes | yes | yes |
| `order.confirmed` - rule 5 acceptance | yes | yes | yes |
| `order.rejected` - plus refund | yes | yes | yes |
| `payment.success` | yes | yes | no |
| `payment.failed` | yes | yes | no |
| `delivery.reminder` - day before | yes | no | yes |
| `order.out_for_delivery` | yes | no | yes |
| `order.delivered` | yes | yes | no |
| `order.cancelled` | yes | yes | yes |
| `refund.processed` | yes | yes | yes |
| `review.request` - after delivery | yes | no | no |
| `offer.campaign` | yes | yes | no |

Channel choice per event is **admin-configurable** - the table is the seeded default, not
hardcoded.

## Admin alerts

`order.awaiting_confirmation`, `payment.received`, `slot.near_capacity`,
`stock.low`, `review.pending`, `contact.submitted`.

The confirmation-queue alert matters most: an unattended queue means paying customers
waiting.

## `SendNotificationAction`

The single entry point. Input: event, recipient, context.

1. Build an `idempotency_key` from event, recipient and order
2. Skip if a `notification_logs` row already exists for that key - this is what makes a
   queue retry safe
3. Resolve the enabled channels for the event
4. Render the `notification_templates` row per channel with merge variables
5. Dispatch to each channel driver on a queue
6. Log the result per channel

## `ScheduleDeliveryReminderAction`

Called on `OrderConfirmed`. Writes a `scheduled_notifications` row for the day before
`delivery_date`, at an admin-configured hour, in **IST**.

## `CancelScheduledNotificationsAction`

Called on order cancellation or rejection. Marks pending reminders cancelled, so a
cancelled order never reminds anyone.

## `DispatchDueNotificationsAction`

Scheduled, runs every few minutes. Picks up `scheduled_notifications` where `send_at` has
passed and `sent_at` and `cancelled_at` are null, then hands each to
`SendNotificationAction`.

**If the scheduler is not running, reminders silently never send.** See
[queues-scheduler.md](../../07-operations/queues-scheduler.md).

## `RenderTemplateAction`

Merges variables into a template. Available variables per event are documented in the
admin screen. An unknown variable renders empty rather than throwing - a content mistake
must not break an order confirmation.

## Channel drivers

`FcmChannel`, `MailChannel`, `SmsChannel`, `DatabaseChannel` - each behind a
`NotificationChannel` interface.

A failed channel is logged and does not abort the others: a bounced email must not stop
the SMS.

WhatsApp is out of scope, but a `WhatsAppChannel` implementing the same interface is the
only change needed later.
