# Notifications - Schema

This module owns little data of its own. Templates live in `Content`, device tokens in
`Customers`.

## `notifications`

The standard Laravel database-channel table, which powers the **in-app notification
centre**.

`id` (uuid), `type`, `notifiable_type`, `notifiable_id`, `data` (json), `read_at`,
timestamps.

`data` carries a title, body, an action route and the related order number, so the app can
deep-link from a notification to the order.

## `notification_logs`

| Column | Notes |
|---|---|
| `event` | for example `order.confirmed` |
| `channel` | `fcm`, `mail`, `sms`, `database` |
| `notifiable_type`, `notifiable_id` | recipient |
| `order_id` | FK, nullable |
| `status` | `queued`, `sent`, `failed` |
| `provider_message_id` | string, nullable |
| `error` | text, nullable |
| `idempotency_key` | string, **unique** |
| `sent_at` | timestamp, nullable |

The unique `idempotency_key` - typically event plus recipient plus order - is what makes a
queue retry safe. Without it, a retried job sends the customer a second SMS.

The log is also the audit trail for *did the customer actually get told*, which matters
when an order was rejected and refunded.

## `scheduled_notifications`

| Column | Notes |
|---|---|
| `event` | for example `delivery.reminder` |
| `order_id` | FK |
| `send_at` | timestamp - the day before delivery |
| `sent_at` | timestamp, nullable |
| `cancelled_at` | timestamp, nullable |

Created when an order is confirmed, cancelled if the order is later cancelled. A separate
table rather than a delayed queue job, so a cancelled order reliably stops its reminder.

## Templates - owned by `Content`

`notification_templates`: `event`, `channel`, `subject`, `body`, `is_active`, unique on
(`event`, `channel`). See [content/schema.md](../content/schema.md).

## Models

`NotificationLog`, `ScheduledNotification`.
