# Security Checklist

Run through this before completing **any** task, per the global standard.

## General scan of changed code

- [ ] SQL injection - no raw or string-interpolated queries
- [ ] Sort and filter parameters validated against an **allow-list** before reaching a query
- [ ] Mass assignment - `$fillable` set on every model
- [ ] Endpoint authorization present on every route
- [ ] **IDOR on `/{id}` routes** - always scoped to the authenticated user
- [ ] No committed credentials or keys
- [ ] Uploads validated by mime and size, never by client extension

## IDOR surfaces in this project

`/addresses/{id}` · `/cart/items/{id}` · `/orders/{orderNumber}` ·
`/notifications/{id}` · every admin detail route.

Each resolves through a **caller-scoped Repository method**, never a bare
`Model::find($id)`. A record the caller does not own returns **404, not 403** - a 403
confirms the record exists.

## Firebase auth

- [ ] ID token signature verified against Google public keys
- [ ] `aud`, `iss` and `exp` all checked
- [ ] **Phone number read only from verified claims** - never from a client-supplied field
- [ ] Disabled accounts rejected at `FindOrCreateUserAction`
- [ ] Service account JSON gitignored, not committed

The phone-from-claims rule is the most important line in the auth path. Without it, anyone
can post someone else number and receive a valid session.

## Razorpay

- [ ] Payment signature verified server-side with a **timing-safe** comparison
- [ ] Webhook signature verified before any processing
- [ ] Webhook replays are no-ops via the unique `event_id`
- [ ] Refund amounts taken from the recorded payment, never recalculated
- [ ] Keys in `.env` only - not in settings, not in the database, not in client code
- [ ] A client-reported payment success is never trusted

## Business rules re-validated server-side

The client result is always advisory. `PlaceOrderAction` re-checks:

- [ ] PIN serviceability (rule 2)
- [ ] Delivery date eligibility (rule 1)
- [ ] Slot capacity, **under a row lock** (rule 4)
- [ ] Line prices from current variant prices
- [ ] Coupon validity and limits

## Admin panel

- [ ] Every route permission-gated - this is where authorization is most often forgotten
- [ ] Exports containing phone numbers permission-gated
- [ ] Media deletion blocked when still referenced
- [ ] Status transitions validated against an allow-list

## Rate limiting

- [ ] `/auth/firebase`
- [ ] `/delivery/check/{pincode}` - otherwise a free enumeration of the service area
- [ ] `/coupons/validate` - otherwise a coupon-code brute force
- [ ] `/content/contact`

## Data exposure

- [ ] `firebase_uid` never serialised to a client
- [ ] Only whitelisted settings exposed at `/content/settings`
- [ ] Raw gateway payloads visible to admins only
- [ ] Order numbers used in public URLs, never sequential primary keys
