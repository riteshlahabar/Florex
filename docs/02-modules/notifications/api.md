# Notifications - API

Prefix `/api/v1`, declared in `routes/api/v1/notifications.php`. All seven require a
Sanctum token.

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
id             -> uuid
event          -> "order.confirmed"
title          -> "Your FLOREX order FX10248 is confirmed"
body           -> "It will arrive on 12-12-2026 between 9:00 AM - 12:00 PM ..."
action         -> { type: "order", order_number: "FX10248" }
is_read        -> false
read_at        -> null
created_at     -> "04-12-2026 14:30"
created_at_iso -> "2026-12-04T14:30:00+05:30"
```

`action` is what lets the app deep-link from a notification into the order screen, and it
mirrors the FCM data payload so a tap routes identically whether it came from a push or
from this list.

`created_at` is given twice on purpose: `dd-mm-yyyy HH:mm` in IST to show, and an ISO
value to sort on, so the client never parses or shifts a timezone.

## Listing

```
GET /notifications?page=2&per_page=20
```

Newest first. `per_page` is capped by `api.pagination.max_per_page`, the same cap the rest
of the API pages on.

`meta` carries the four documented pagination keys **plus `unread_count`**, so the app can
refresh its badge from the list response rather than issuing a second request:

```
{ "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 20, "total": 34, "last_page": 2,
            "unread_count": 3 } }
```

`POST /notifications/read-all` answers `{ "data": { "marked_read": 2 } }` - how many rows
were still unread, so a client holding a stale count can reconcile without re-listing.
`DELETE` answers the standard `{ "data": { "ok": true } }`.

Marking an already-read notification read again is a **no-op, not an error**: the app
marks rows read optimistically and may retry after a dropped connection.

## Preferences

**Promotional** notifications are off until the customer turns them on. Transactional ones - order
placed, confirmed, rejected, cancelled, refunded, delivery reminder - are **not**
optional, since they concern money the customer has already paid.

```
GET /notifications/preferences
{ "data": { "promotional_push": true, "promotional_email": false } }
```

`PATCH` is **partial**: only the toggles actually sent are changed, so an old app build
that knows about one of them cannot silently reset another it has never heard of.

Transactional flags are not in the rules, so a client sending one is **ignored rather than
refused** - the response is the customer's real preferences, and they can see what applied.
A non-boolean value is a `422 VALIDATION_FAILED` with the error keyed on the field.

Reading preferences writes nothing: a customer who has never saved any gets the defaults,
both off (on until 28-12-2026, D-23a).

The website saves the same two choices with `PATCH /account/marketing`.

## Push payload

FCM messages carry a data payload mirroring `action`, flattened to string keys because FCM
data values must be strings - `event`, `action_type`, `action_order_number`. The app reads
`action_type` and routes on it, so a cold-start tap still lands on the right screen.

The app has one map for both, `notificationTarget`. It knows `order` (with a number), `orders`, `account`,
`wishlist`, `cart` and `shop`; any other type opens nothing, so add it to the app before sending it.

Titles and bodies come from the admin-editable templates, never from client-side strings.

## Security

`/notifications/{id}` is an IDOR surface. The id is constrained to a uuid and both
endpoints resolve through a caller-scoped repository method, raising a not-found for
somebody else's row - so the answer is **404, never 403**, because a 403 would confirm the
row exists.

`read-all` and `preferences` are declared **before** `{notification}` in the route file
and the wildcard is uuid-constrained, so neither literal path can be swallowed by it.

Dismissing a notification does not touch its `notification_logs` row. The log is the audit
trail for whether the customer was told, and a customer tidying their inbox must not erase
it.

## Not built here

A campaign's push has `action_type` `shop`. `offer.campaign` has no endpoint. Promotional sends are an admin action, not something a
customer's app triggers.
