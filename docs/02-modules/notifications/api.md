# Notifications - API

Prefix `/api/v1`. All require a Sanctum token.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/notifications` | In-app notification centre, paginated |
| `GET` | `/notifications/unread-count` | Badge count |
| `POST` | `/notifications/{id}/read` | Mark one read - **user-scoped** |
| `POST` | `/notifications/read-all` | Mark all read |
| `DELETE` | `/notifications/{id}` | Dismiss - **user-scoped** |
| `GET` | `/notifications/preferences` | Current opt-ins |
| `PATCH` | `/notifications/preferences` | Update opt-ins |

Device token registration lives in the `Customers` module at `POST /devices`.

## Notification shape

```
id        -> uuid
event     -> "order.confirmed"
title     -> "Your FLOREX order is confirmed"
body      -> "Order FX10248 will arrive on 12-12-2026, 9:00 AM to 12:00 PM"
action    -> { type: "order", order_number: "FX10248" }
read_at   -> null
created_at-> "04-12-2026 14:30"
```

`action` is what lets the app deep-link from a push into the order screen.

## Preferences

A customer may opt out of **promotional** notifications. Transactional ones - order
placed, confirmed, rejected, refunded, delivery reminder - are **not** optional, since
they concern money the customer has already paid.

```
promotional_push  -> true
promotional_email -> false
```

## Push payload

FCM messages carry a data payload mirroring `action`, so a cold-start tap routes
correctly. Notification titles and bodies come from the admin-editable templates, never
from client-side strings.

## Security

`/notifications/{id}` is an IDOR surface - lookups resolve through a user-scoped
Repository method.
