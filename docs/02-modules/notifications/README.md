# Notifications Module

Namespace `Florex\Notifications`.

Delivers transactional and promotional messages across FCM push, email, SMS and an in-app
notification centre.

## Responsibility

- Channel drivers: FCM, mail, SMS, database
- Rendering admin-editable templates
- Listening to domain events from `Orders`, `Payments` and `Content`
- The scheduled day-before delivery reminder
- Admin alerts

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
- WhatsApp is out of scope but the channel sits behind an interface, so it drops in later

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases and the event map |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
