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

| Setting | Meaning |
|---|---|
| `notify.<event>.push` | Enable push for an event |
| `notify.<event>.mail` | Enable email |
| `notify.<event>.sms` | Enable SMS |
| `notify.reminder_hour` | Hour, IST, the day-before reminder sends |

SMS provider and Firebase credentials live in `.env`, not here. The screen shows only
whether each channel is configured.

## Campaigns

Promotional sends to customers who opted in: title, body, target segment, schedule.
Respects promotional opt-outs. Transactional notifications are never suppressible.

## Deliberately absent

- No editing a sent notification - the log is history
- No re-sending a transactional notification by hand, which would confuse the customer
  about order state. Re-send is available only for a failed row
