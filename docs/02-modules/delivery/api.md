# Delivery - API

Prefix `/api/v1`. All three are **public** - a customer checks serviceability before
signing in.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/delivery/check/{pincode}` | Rule 2 - is this PIN serviceable |
| `GET` | `/delivery/dates` | Rule 1 - selectable delivery dates |
| `GET` | `/delivery/slots?date=dd-mm-yyyy` | Rule 4 - slots with remaining capacity |

## `GET /delivery/check/{pincode}`

```
serviceable      -> true
area_name        -> "Nashik Road"
delivery_charge  -> { paise: 5000, display: "INR 50" }
district         -> "Nashik"        (null when the PIN is not in the directory)
state            -> "Maharashtra"   (null likewise)
```

`district` and `state` pre-fill an address form; the customer can change them.

On failure, `serviceable` is `false` with an admin-managed message. The response is
**advisory** - the authoritative check happens in the order transaction.

## `GET /delivery/dates`

`?product=slug` (28-12-2026, optional): the dates for that product; 404 when it is not on sale. Without it, a
signed-in caller gets the dates that suit **everything in their cart**, a guest the shop's own rules only.

Returns dates already filtered by lead time, cut-off, advance window, weekdays, blackout dates and
all-slots-full; a date no active slot runs on (slot date ranges) is left out. Each entry carries the date in `dd-mm-yyyy` plus an ISO value for the
client date picker.

## `GET /delivery/slots`

```
id          -> 2
label       -> "12:00 PM to 3:00 PM"
available   -> true
remaining   -> 4
```

Only slots whose date range covers the date are listed (a slot with no range runs every
day), without those closed for the date or too soon for the notice in hours. Takes `?product=slug` as
`/delivery/dates` does. Response shape unchanged.

`remaining` is read live, never cached. A full slot returns `available: false` rather than
being omitted, so the app can show it greyed out as the prototype does.

## Rate limiting

`/delivery/check/{pincode}` is throttled - it is otherwise a free enumeration of the
service area.

## Error codes

| Code | Meaning |
|---|---|
| `PIN_NOT_SERVICEABLE` | PIN missing or inactive |
| `DATE_NOT_ELIGIBLE` | Too soon, past the cut-off, too far out, a weekday off, a blackout date, or a product's lead time or dates |
| `SLOT_UNAVAILABLE` | Slot at capacity, inactive, unknown, closed or not running on that date, or inside the notice in hours |

These same codes surface from order placement, so the Flutter client maps them once.
