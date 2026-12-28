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

## Sign-in codes

- [ ] Code stored only as a **hash**, compared with `Hash::check` (constant time)
- [ ] Single use - `consumed_at` set on success, and when a newer code replaces it
- [ ] Attempt cap enforced per code; the cap kills the real code too
- [ ] Per-address cooldown enforced in the Action, under `throttle:auth` per IP
- [ ] Code generated with `random_int`, never `rand` or `Str::random`
- [ ] **Identity taken from `VerifyEmailOtpAction`'s return value** - never from the
      request body's email field
- [ ] `/otp/send` answers identically for a known and an unknown address (no account
      enumeration)
- [ ] The code never appears in a response, a log line or a column
- [ ] Disabled accounts rejected at `FindOrCreateUserAction`
- [ ] The email address is not editable through `PATCH /me` or the profile form

The identity-from-the-Action rule is the most important line in the auth path. A
controller that passed the request field into `FindOrCreateUserAction` would be a sign-in
as anyone, for anyone.

## Mail credentials

- [ ] `mail.password` stored as a `password` setting - encrypted with the app key
- [ ] Masked in the settings table, the detail row and every export
- [ ] Refused by the settings import (a masked round-trip must not overwrite the real one)
- [ ] Blank on save keeps the stored value rather than clearing it
- [ ] Settings screen gated on `settings.manage` (Super admin only)

## Razorpay

- [ ] Payment signature verified server-side with a **timing-safe** comparison
- [ ] Webhook signature verified before any processing
- [ ] Webhook replays are no-ops via the unique `event_id`
- [ ] Refund amounts taken from the recorded payment, never recalculated
- [ ] Keys in `.env` only - not in settings, not in the database, not in client code
- [ ] A client-reported payment success is never trusted
- [ ] `RAZORPAY_BYPASS` is `false` wherever real customers order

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
- [ ] A new price, stock, setting, role or customer-account change calls `RecordAuditAction` in its transaction
- [ ] A password, key or token reaches the change log only through `AuditEntry::secret()`
- [ ] A new column naming an admin is added to `AdminUserTableRepository::NAMED_IN`

## Backups and system emails

- [ ] `BACKUP_PATH` is outside every website folder and not in git; the folder is `700`
- [ ] The database password goes to mysqldump in an options file, never in the command
- [ ] A new system email holds no exception message, request data or customer detail (`SystemAlerts`)

## Rate limiting

- [ ] `/auth/otp/send` and `/auth/otp/verify`, plus the web `/login`, `/login/verify`
      and `/login/resend` steps
- [ ] `/delivery/check/{pincode}` - otherwise a free enumeration of the service area
- [ ] `/coupons/validate` - otherwise a coupon-code brute force
- [ ] `/content/contact`
- [ ] Product questions and reports (`question`, `report`: 3 a minute, 20 a day per customer)

## Data exposure

- [ ] `code_hash` and the mail password never serialised to a client
- [ ] Only whitelisted settings exposed at `/content/settings`
- [ ] No price in structured data, meta or social tags, or analytics events for anyone who may not see it
- [ ] JSON printed in a page goes through `JsonLd::encode()`; a customer beside their own words through `PublicAuthor`
- [ ] Raw gateway payloads visible to admins only
- [ ] Order numbers used in public URLs, never sequential primary keys

## Production settings (checked 05-12-2026)

| Setting | Production value | Why |
|---|---|---|
| `APP_ENV` | `production` | debug pages, error detail and dev tooling all keyed off it |
| `APP_DEBUG` | `false` | debug pages print config and stack traces |
| `SESSION_SECURE_COOKIE` | `true` | session cookie only over HTTPS |
| `SESSION_ENCRYPT` | `true` | session payloads encrypted at rest in the `sessions` table |
| `TRUSTED_PROXIES` | the proxy addresses, or empty | only behind a proxy; empty trusts no `X-Forwarded-*` header |
| `RAZORPAY_ENABLED` | `true` once the keys are set | keys alone never offer online payment |
| `RAZORPAY_BYPASS` | `false` | `true` confirms every order without money; ignored with a live key |
| `FIREBASE_PROJECT_ID` | the client's project id | FCM push only; sign-in does not use it |
| Settings > Mail | real SMTP credentials, proved with the test email | sign-in codes depend on them |

Built-in protections: `SecurityHeaders` middleware (frame, sniffing, referrer,
permissions, HSTS over HTTPS); `throttle:auth` on the web and API OTP steps; admin
`admin.can:` checks re-run on every Livewire update (persistent middleware); exported
cells starting with `= + - @` are prefixed so spreadsheets treat them as text
(`SafeCell`). A Content-Security-Policy (`App\Support\Http\ContentSecurityPolicy`, 18-12-2026):
`frame-ancestors 'self'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, plus Razorpay's checkout, API and reporting hosts; scripts and
styles still allow `'unsafe-inline'` (prototype and Cuba inline code) and scripts `'unsafe-eval'`
(Alpine inside Livewire) - tighten with nonces once the inline code is moved into bundles.
