# Notifications - Schema

This module owns little data of its own. Templates live in `Content`, device tokens in
`Customers`.

## `notifications`

The standard Laravel database-channel table, which powers the **in-app notification
centre**.

`id` (uuid), `type`, `notifiable_type`, `notifiable_id`, `data` (json), `read_at`,
timestamps.

`data` carries a title, body, an action route and the related order number, so the app can
deep-link from a notification to the order. Written by `Channels\DatabaseChannel`, read
through `Repositories\NotificationRepository`, which scopes **every** query to the owning
customer - that scoping is the IDOR guard for `/notifications/{id}`.

The rows are read through `Illuminate\Notifications\DatabaseNotification`; this module
adds no model of its own for them.

## `notification_logs`

| Column | Notes |
|---|---|
| `event` | for example `order.confirmed` |
| `channel` | `fcm`, `mail`, `sms`, `database` |
| `notifiable_type`, `notifiable_id` | recipient; **both null for an operations alert** |
| `order_id` | FK, nullable |
| `campaign_id` | FK, nullable; set on a campaign's messages, so its counts come from here |
| `status` | `queued`, `sent`, `failed` |
| `provider_message_id` | string, nullable |
| `error` | text, nullable |
| `idempotency_key` | string, **unique** |
| `sent_at` | timestamp, nullable |

The unique `idempotency_key` is what makes a queue retry safe. Without it, a retried job
sends the customer a second SMS. It is `event | recipient | order | channel` - and the
**channel is part of it**, because the log carries one row per channel: without it the
email would claim the key and every other channel would be skipped as a duplicate.

`NotificationLogRepository::claim()` leans on the unique constraint rather than a
read-then-write. Two workers picking up the same retry at the same moment would both pass
an `exists()` check; the loser of an insert race gets null and sends nothing.

The log is also the audit trail for *did the customer actually get told*, which matters
most when an order was rejected and refunded.

## `campaigns`

| Column | Notes |
|---|---|
| `title`, `message` | string 120, text; plain text |
| `channels` | json, `fcm` and / or `mail` |
| `status` | `draft`, `sending`, `sent`, `stopped` |
| `sent_by` | FK `admin_users`, nullable |
| `started_at` | timestamp, nullable |

Holds no customer data: who got it is in `notification_logs`.

## `scheduled_notifications`

| Column | Notes |
|---|---|
| `event` | for example `delivery.reminder` |
| `order_id` | FK |
| `send_at` | timestamp - the day before delivery, at the configured IST hour |
| `sent_at` | timestamp, nullable |
| `cancelled_at` | timestamp, nullable |

Created when an order is confirmed, cancelled if the order is later cancelled or rejected.
A separate table rather than a delayed queue job, so a cancelled order reliably stops its
reminder - a job already on the queue cannot be recalled.

`send_at` is written **in IST, not UTC**. `app.timezone` is `Asia/Kolkata`, so Eloquent
writes and reads every datetime in that zone; converting to UTC first would store `12:30`
and have it read back as `12:30 IST`, and the reminder would arrive at lunchtime. `due()`
compares against `now()`, which is in the same zone, so the two agree.

That is a project-wide rule, not a quirk of this table — the measured round trip and the
rule it implies ("never convert a datetime before storing it") are in
[conventions.md](../../00-overview/conventions.md).

## `notification_preferences`

| Column | Notes |
|---|---|
| `user_id` | FK, **unique** - one row per customer |
| `promotional_push` | boolean, default false |
| `promotional_email` | boolean, default false |

Its own table rather than columns on `users`: `users` belongs to the Customers module, and
marketing consent is this module's concern - columns there would make Phase 5
un-removable.

A customer with **no row has not said yes**, so a missing row and a row holding the defaults
mean the same thing and the app never has to treat "no preferences yet" as a separate
state. `NotificationPreference::DEFAULTS` declares those defaults once, so the table
default and what the API reports cannot drift. Until 28-12-2026 both were on by default; the migration set
every saved row to off, because a default is not a yes (D-23a).

Only promotional channels appear here. Transactional notifications concern money the
customer has already paid and are deliberately **not** representable, so there is no
switch for anyone to try to flip.

## Templates - owned by `Content`

`notification_templates`: `event`, `channel`, `subject`, `body`, `is_active`, unique on
(`event`, `channel`). See [content/schema.md](../content/schema.md).

This module **only reads** that table, through `NotificationTemplateRepository`. The write
side is the admin screen. Reads are cached as attribute rows via `App\Support\Cache\ModelCache`
(never as models - see [caching.md](../../01-architecture/caching.md)), so rendering an
order confirmation does not cost a query per channel.

**An active row is what enables a channel.** Turning SMS off for an event means
deactivating its row, not changing code.

## Settings - owned by `Content`

Seeded by this module into Content's `settings` table, group `notifications`:

| Key | Default | Meaning |
|---|---|---|
| `notifications.reminder_hour` | `18` | Hour, IST, the day-before reminder sends |
| `notifications.admin_alert_emails` | *(empty)* | Comma-separated operations recipients |

`admin_alert_emails` is seeded **empty** on purpose. A placeholder address would send real
new-order alerts somewhere nobody reads, which is worse than sending none: the
queue would look attended when it is not.

## Models

`NotificationLog`, `ScheduledNotification`, `NotificationPreference`, `Campaign`.
