# Notifications - Actions and Event Map

## Customer event map

| Event | In-app | Push | Email | SMS |
|---|---|---|---|---|
| `order.placed` - awaiting confirmation | yes | yes | yes | yes |
| `order.confirmed` - rule 5 acceptance | yes | yes | yes | yes |
| `order.rejected` - plus refund | yes | yes | yes | yes |
| `order.cancelled` | yes | yes | yes | yes |
| `order.processing` | yes | yes | yes | no |
| `refund.requested` - staff started it | yes | yes | yes | no |
| `refund.processed` | yes | yes | yes | yes |
| `refund.failed` | yes | yes | yes | no |
| `payment.success` | yes | yes | yes | no |
| `payment.failed` | yes | yes | yes | no |
| `delivery.reminder` - day before | yes | yes | no | yes |
| `order.out_for_delivery` | yes | yes | no | yes |
| `order.delivered` | yes | yes | yes | no |
| `review.request` - after delivery | yes | yes | no | no |
| `question.answered` | yes | yes | yes | no |
| `offer.campaign` | no | yes | yes | no |

Declared on `Enums\NotificationEvent::defaultChannels()` and seeded from there by
`NotificationTemplateSeeder`, so the table and the seeder cannot disagree.

**This is the seeded default, not the live rule.** What actually fires is the set of
**active `notification_templates` rows** for the event: the admin turns a channel off by
deactivating its row. There is no channel matrix in code to override it.

Customer events all include the in-app centre, because it is the one place a customer can
go back and re-read what they were told.

## Admin alerts

`admin.order.awaiting_confirmation`, `admin.payment.received`,
`admin.slot.near_capacity`, `admin.stock.low`, `admin.review.pending`,
`admin.contact.submitted`, `admin.order.cancelled`, `admin.order.cancellation_requested`,
`admin.refund.failed`, `admin.question.pending`, `admin.content.reported`.

Mail only. FLOREX staff are not customers - they have no registered handset and no in-app
centre - so mail is the only channel the matrix enables for an `admin.` event.

The paid-order alert (`admin.payment.received`) matters most: the payment confirms the order by
itself, so the email is what tells staff there is one to start. `order.placed` and
`admin.order.awaiting_confirmation` were raised only for COD orders and nothing sends them since
D22; their templates and old log rows stay.

**Wired today:**

| Alert | Event | Listener |
|---|---|---|
| `admin.payment.received` | `Orders\Events\OrderPaid`; a late payment says to refund it | `NotifyAdminOrderPaid` |
| `admin.order.cancelled` | `Orders\Events\OrderCancelled`, only when the customer did it | `NotifyAdminOrderCancelled` |
| `admin.order.cancellation_requested` | `Orders\Events\OrderCancellationRequested` | `NotifyAdminCancellationRequested` |
| `admin.refund.failed` | `Payments\Events\RefundSettled`, failed | `NotifyRefundSettled` |
| `admin.question.pending` | `Catalog\Events\QuestionAsked` | `NotifyAdminQuestionPending` |
| `admin.content.reported` | `Catalog\Events\ContentReported`, once per review, question or answer | `NotifyAdminContentReported` |
| `admin.review.pending` | `Catalog\Events\ReviewSubmitted` | `NotifyAdminReviewPending` |
| `admin.contact.submitted` | `Content\Events\ContactFormSubmitted` | `NotifyAdminContactSubmitted` |
| `admin.slot.near_capacity` | `Delivery\Events\SlotNearCapacity` | `NotifyAdminSlotNearCapacity` |
| `admin.stock.low` | `Catalog\Events\VariantStockLow` | `NotifyAdminStockLow` |

All events dispatch after commit. The slot event fires only on the booking that crosses
`delivery.near_full_percent`, and the stock event only on the change that takes a variant
down across `catalog.low_stock_threshold` - neither fires again while it stays there.
Alerts that can repeat for one order (review, contact, slot, stock) pass a `reference` to
`SendAdminAlertAction`, which is appended to the idempotency key so the second review is
not swallowed as a duplicate.

The low-stock reference is **the variant plus the IST date**, so operations hears at most
once a day per variant. `variant:7` alone would be claimed by the first alert forever:
restock on Tuesday, sell down again on Wednesday, and the second alert would be skipped
as a duplicate of the first.

## `SendNotificationAction`

The single entry point. Every listener, the scheduler and the admin arrive here.

1. Resolve the channels for the event and recipient (`ResolveChannelsAction`)
2. Claim an `idempotency_key` per channel - an already-logged send is skipped, which is
   what makes a queue retry safe
3. Queue **one job per channel**, in one transaction with its key: a process stopped between the two leaves
   no message that waits for ever

**One job per channel, not one job for all of them.** A bounced email must not stop the
SMS, and a single job that threw halfway would, on retry, re-send the channels that had
already succeeded.

Nothing is sent inline: a customer paying must never wait on an SMS gateway.

Rendering happens inside the job, not here, so an admin editing a template between queue
and send gets their new words.

## `ResolveChannelsAction`

Two gates, in this order:

1. **An active template row** - channel choice per event is admin-editable.
2. **The customer's promotional opt-ins**, and only for promotional events. No yes, no message.

Checked when the message is queued and again just before it is sent, so somebody who unsubscribes in between
gets nothing (the log row reads failed, "The customer no longer wants these messages.").

`offer.campaign` is the only promotional event. Transactional notifications concern money
the customer has already paid, so an opt-out can never suppress one - that asymmetry is
why the check lives here and not inside the template lookup.

## `RenderTemplateAction`

Merges `{{ variable }}` into the template. An unknown variable renders **empty rather than
throwing**: a typo an admin leaves in a template must never abort an order confirmation.

Variables for order events come from `Support\OrderNotificationContext::variables()` -
`order_number`, `customer_name`, `recipient_name`, `delivery_date`, `delivery_slot`,
`total`, `pincode`, `full_address`, `status`, plus `reason` on rejection, cancellation and a requested refund.
In a refund message `total` is the amount of that refund (`forRefund()`).
`full_address` is the whole address in the standard order, PIN included, so a template must
not add `pincode` after it.
Dates arrive `dd-mm-yyyy` in IST and money already formatted, so a template never does
either itself.

## `ScheduleDeliveryReminderAction`

Called on `OrderConfirmed`. Writes a `scheduled_notifications` row for the day before
`delivery_date`, at `notifications.reminder_hour` in **IST**.

Confirmation is the right moment: at placement it would need cancelling for every rejected
order, and any later it would miss orders confirmed close to their delivery date.

Idempotent on (event, order), so confirming twice does not schedule two reminders. A
delivery so close that the day-before moment has already passed gets **no** reminder
rather than an immediate one.

## `CancelScheduledNotificationsAction`

Called on order cancellation, rejection and rescheduling. Marks pending reminders cancelled, so a
cancelled order never reminds anyone.

## `DispatchDueNotificationsAction`

Scheduled, every five minutes. Picks up rows where `send_at` has passed and `sent_at` and
`cancelled_at` are null, then hands each to `SendNotificationAction`. Batched at 200 a
tick, so a scheduler that was down overnight cannot load every pending row into one
process.

A row is marked sent whether or not it was still appropriate to send, and an order that
left a deliverable state is skipped - cancellation racing a long queue run is exactly what
that second guard is for. Reminding somebody about an order FLOREX is no longer going to
deliver is worse than not reminding them.

**If the scheduler is not running, reminders silently never send.** See
[queues-scheduler.md](../../07-operations/queues-scheduler.md).

## `SendAdminAlertAction`

Raises an operations alert to every address in `notifications.admin_alert_emails`.
Malformed and duplicated addresses are dropped. No configured address means no alert, and
that is a configuration gap rather than an error - the order itself is unaffected.

Recipients are a setting rather than a role on a user table, so the alert keeps working
however staff accounts end up modelled.

## `SendSystemAlertAction`

Emails about the system itself (errors, failed jobs, refunds not sent, backups, scheduler, worker) to the same addresses,
read by `Support\StaffAlertRecipients`. Sent directly, not queued and not in `notification_logs`; never throws. Repeats are
grouped by `Support\AlertThrottle`. See [monitoring.md](../../07-operations/monitoring.md).

| Action | Called by |
|---|---|
| `ReportUnexpectedErrorAction` | every reported exception, `bootstrap/app.php` |
| `CheckSystemHealthAction` | `florex:monitor:check`, every 5 minutes |
| `WatchSchedulerAction` | the website after a page, at most every 5 minutes |

## Campaigns

`SaveCampaignAction` · `DeleteCampaignAction` (both draft only) · `SendCampaignAction` · `SendCampaignChunkAction`.

1. `SendCampaignAction` locks the row, so two clicks start it once, and queues `SendCampaignChunkJob`.
2. Each job takes the next 50 customers from `CampaignAudienceRepository` (approved, active, said yes to the
   channel, reachable on it) and hands each to `SendNotificationAction`, with `campaign:<id>` in the idempotency
   key: nobody gets it twice, whatever is retried.
3. The next job runs a minute later, so order messages on the same queue never wait behind a campaign.

Out of tries the campaign reads "Stopped part way" and staff can send the rest.

## Marketing consent

One place, `notification_preferences`, for the app (API), the website (Account Details, and an unticked box at
sign-up) and the unsubscribe link. `MailChannel` adds the link and the one-click `List-Unsubscribe` headers to every
promotional email, so no template can leave them out. The link is signed, needs no sign-in and does not expire;
opening it changes nothing, its button does (`UnsubscribeFromOffersAction`).

## Notification-centre Actions

`ListNotificationsAction` · `CountUnreadNotificationsAction` ·
`MarkNotificationReadAction` · `MarkAllNotificationsReadAction` ·
`DeleteNotificationAction` · `GetNotificationPreferencesAction` ·
`UpdateNotificationPreferencesAction`.

The two that take an id are the IDOR surface: both resolve through the caller-scoped
repository and raise `ModelNotFoundException` for somebody else's row, so the API answers
**404, not 403**.

## Channel drivers

`DatabaseChannel`, `FcmChannel`, `MailChannel`, `SmsChannel` - each implementing
`Contracts\NotificationChannelDriver`, resolved by `Channels\ChannelRegistry`.

A failed channel is logged and does not abort the others. The driver **throws** and
`SendNotificationOnChannelJob` catches it: letting it bubble would retry a send whose
idempotency key is already claimed, which could never deliver anything and would only fill
`failed_jobs` with work that cannot succeed.

Email and a registered handset are both optional on a FLOREX account - the phone is the
identity - so "no email address" and "no registered device" are ordinary logged failures,
not bugs.

Two transports sit behind their own interfaces so the channels stay testable and the real
providers drop in without touching notification logic:

| Contract | Implementations |
|---|---|
| `Contracts\SmsGateway` | `LogSmsGateway` (default; DLT/TRAI registration outstanding) |
| `Contracts\PushSender` | `FirebasePushSender`, `LogPushSender` (no credentials present) |

`FirebasePushSender` **deletes** tokens FCM reports unknown or invalid: a wiped or
reinstalled handset would otherwise keep its row forever and every later send to that
customer would report a failure that is not one. A partial multicast failure is still a
success - if one of three phones took the push, the customer was told.

WhatsApp is out of scope. Adding it later is one enum case, one driver and one
registration; nothing in `SendNotificationAction`, the job or any listener changes.

## Listeners

| Event | Listener | Also does |
|---|---|---|
| `OrderConfirmed` | `NotifyOrderConfirmed` | schedules the day-before reminder |
| `OrderPaid` | `NotifyOrderPaid` | - (`payment.success`; a late payment says the order is not going ahead) |
| `OrderPaymentFailed` | `NotifyOrderPaymentFailed` | - (once per order, however many attempts fail) |
| `RefundRequested` | `NotifyRefundRequested` | - (not for a cancel or rejection, whose message says it) |
| `RefundSettled` | `NotifyRefundSettled` | alerts staff when it failed |
| `QuestionAnswered` | `NotifyQuestionAnswered` | - (once, when the answer becomes public) |
| `OrderRejected` | `NotifyOrderRejected` | cancels pending reminders |
| `OrderCancelled` | `NotifyOrderCancelled` | cancels pending reminders |
| `OrderStatusAdvanced` | `NotifyOrderStatusAdvanced` | asks for a review on delivery |
| `OrderRescheduled` | `MoveDeliveryReminder` | cancels the old reminder, schedules one for the new date; sends nothing itself |

After a failed delivery, "out for delivery" and the reminder are sent again: their idempotency key
gets `ref:attempt:N` from the second attempt on.

Registered in `NotificationsServiceProvider`. One listener per event, each with one reason
to change.

`OrderStatusAdvanced` notifies `processing`, `dispatched` and `delivered`. The steps in between
deliberately do not: they change nothing the customer can act on, and a message per
internal step trains people to ignore the ones that matter.

None of these resolves *who* changed the order, so the Phase 4 split of staff into
`admin_users` - which made `changed_by` ambiguous without `changed_by_type` - does not
reach them.
