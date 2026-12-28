# Notifications - Admin Screens

## Notification templates

One row per event and channel. Columns: event, channel, subject, active, last edited.

Form: subject, body, active, plus the **available merge variables** for that event listed
beside the editor, and a **send test** action to the logged-in admin.

Editing copy here changes what customers receive with no deploy - which is the point of a
client-managed system.

An unknown variable renders empty rather than throwing. A content mistake must never break
an order confirmation.

## Notification log

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
export.

Columns: event, channel, recipient, order, status, provider message id, sent at, error.
Filters: event, channel, status, date range.

This is the answer to *did the customer actually get told* - which matters most when an
order was rejected and refunded. A failed SMS on a rejection is a support call waiting to
happen.

## Scheduled notifications

Pending reminders: order, event, send at, status. Filters by date.

Operationally useful as a scheduler health check - a growing pile of overdue rows with no
`sent_at` means the scheduler has stopped.

## Channel settings

**There are no per-channel settings. The template row's `is_active` flag *is* the switch.**

This replaced a planned set of `notify.<event>.<channel>` settings. `notification_templates`
is already unique on (`event`, `channel`), so a boolean per event per channel would have
been a second source of truth for the same fact - and the two would eventually disagree,
leaving a channel that is "enabled" with no copy to send or "disabled" with an active
template. One flag, on the row that holds the words, cannot drift.

So the templates screen above is also the channel matrix: the `active` column decides
whether an event reaches that channel at all. Phase 5 seeds the documented default matrix
as active rows; see [actions.md](actions.md).

Two settings do exist, in Content's `settings` table under group `notifications`:

| Setting | Default | Meaning |
|---|---|---|
| `notifications.reminder_hour` | `18` | Hour, **IST**, the day-before reminder sends |
| `notifications.admin_alert_emails` | *(empty)* | Comma-separated operations recipients |

`admin_alert_emails` is edited in **Settings > Alerts and reminders** (25-12-2026); the reminder hour
has no screen. `admin_alert_emails` ships empty and **must be filled in on install**, or no
new-order alert is sent. It needs to be prominent on the screen rather than a
quiet blank field: an unconfigured value means staff find out an order is waiting only by
opening the dashboard.

SMS provider and FCM credentials live in `.env`; the mail credentials are the `mail`
settings group (D18). The screen shows only
whether each channel is configured.

## Campaigns

Promotions > Campaigns, `offers.manage` (Super admin, Manager). Built 28-12-2026, not tested.

- List: title, channels, status, sent / failed / waiting counts, sent on, by. Status filter, search, sort. Export
  only: an imported campaign would look like something customers were sent.
- Write (title up to 120, message up to 1000 characters, push and / or email) saves a **draft**. Its page shows how
  many customers it reaches now; **Send** asks first.
- Only a draft can be edited or deleted. A sent one stays as the record, with counts per channel.
- "Stopped part way" offers **Send the rest**.
- To everybody who said yes: no segments and no schedule (D-23c).

Transactional notifications are never suppressible.

## Deliberately absent

- No editing a sent notification - the log is history
- No re-sending a transactional notification by hand, which would confuse the customer
  about order state. Re-send is available only for a failed row
