# Notifications Module

Namespace `Florex\Notifications`.

Delivers transactional and promotional messages across FCM push, email, SMS and an in-app
notification centre.

## Responsibility

- Channel drivers: FCM, mail, SMS, database
- Rendering admin-editable templates
- Listening to domain events from `Orders`, `Payments`, `Catalog`, `Customers`, `Delivery` and `Content`
- The scheduled day-before delivery reminder
- Admin alerts
- Campaigns, marketing consent and the unsubscribe link

## Not its responsibility

- Template storage (`Content` owns `notification_templates`)
- Device token storage (`Customers` owns `device_tokens`)
- Deciding business state - this module only reacts to events

## Why this module matters more here than usual

FLOREX is an **advance pre-booking** business. A customer books days or weeks ahead and
will forget. The **day-before delivery reminder is essential**, not a nice-to-have, and it
is a scheduled job rather than an event reaction.

Business rule 5 adds a second reason: a customer whose paid order is awaiting confirmation
needs telling when FLOREX accepts or rejects it.

## Hard requirements

- **Queues are mandatory.** A notification must never block a checkout response
- **The scheduler must run** in production, or reminders silently never send
- Sends are **idempotent** - a queue retry must not double-send
- Marketing goes **only to customers who said yes** (D-23a); every marketing email carries an unsubscribe link
- **A message can never break what caused it**: the events are raised after commit and every listener runs inside
  `rescue()` (`NotificationsServiceProvider::listen()`), so a failure goes to the log and the request goes on

## The three decisions to know before changing anything here

1. **An active `notification_templates` row is what enables a channel.** There is no
   channel matrix in code and no per-channel setting. The matrix in
   [actions.md](actions.md) is what the seeder writes, not a rule the code enforces.
2. **One queued job per channel.** A bounced email must not stop the SMS, and a single job
   covering every channel would, on retry, re-send the ones that had already succeeded.
3. **A failed channel is logged, not retried.** The idempotency key is claimed before the
   job is queued, so a retry could never deliver anything - it would only fill
   `failed_jobs`. A notification that did not arrive is diagnosed from its
   `notification_logs` row, not from `failed_jobs`.

Email and a registered handset are both **optional** on a FLOREX account - the phone is
the identity - so "no email address" and "no registered device" are ordinary logged
failures on one channel, not bugs.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases and the event map |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
