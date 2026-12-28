# Authentication

**A one-time code sent on WhatsApp, on both web and app**, exchanged for a Sanctum token. No
passwords anywhere. FLOREX issues and checks the code itself. See
[D20](../00-overview/decisions.md).

## Flow

```
1. Client collects the mobile number
2. POST /api/v1/auth/otp/send  -> FLOREX generates a code, stores its HASH, sends it on WhatsApp
3. Customer reads the code and types it
4. POST /api/v1/auth/otp/verify with { phone, code, mode, sign-up fields? }
5. VerifyPhoneOtpAction checks the code against the row issued for THAT number
6. The Action RETURNS the verified number; that return value is the identity
7. CompleteSignInAction finds the customer (login) or finds/creates them (signup)
8. Laravel issues a Sanctum token
9. All later calls use the Sanctum token
```

The number in the request body is only ever used to *find* the code row. What
identifies the customer is the number `VerifyPhoneOtpAction` returns. A controller that
passed the request field straight into `FindOrCreateUserAction` would be a sign-in as
anyone, for anyone.

## What protects a six-digit number

| Guard | Where | Why |
|---|---|---|
| Stored as a hash (`Hash::make`) | `phone_otps.code_hash` | A database dump hands over no live session |
| Constant-time compare (`Hash::check`) | `VerifyPhoneOtpAction` | A wrong code cannot be narrowed by timing |
| Single use (`consumed_at`) | `VerifyPhoneOtpAction` | A code read off a screenshot is spent |
| One live code per number | `retireOutstanding()` on issue | Two valid codes is two chances for a shoulder-surfer |
| Attempt cap (default 5) | `attempts` column | 10^6 guesses is minutes of scripting, otherwise |
| Per-number cooldown (default 60s) | `SendPhoneOtpAction` | Stops the form being used to message somebody else |
| Per-IP throttle (8/min) | `throttle:auth` | The outer guard, for an attacker with many numbers |
| `random_int` digits | `SendPhoneOtpAction` | A credential must not come from a predictable source |
| Identical answer for any number | `sendOtp` | Sign-in is not an account-enumeration oracle |

The code never appears in a response, a log line or a database column.

## `POST /auth/otp/send`

Request: `{ "phone": "9876543210" }` (`+91` and a leading `0` are accepted)`

Response `200`:

```json
{ "data": { "resend_in": 60, "expires_in_minutes": 10, "code_length": 6 } }
```

The same body whether or not the number has an account - a first-time customer is
signed up by this same flow.

Refusals: `OTP_THROTTLED` (carries `error.retry_after` in seconds), `OTP_SEND_FAILED`
when WhatsApp would not take it, `VALIDATION_FAILED` on the number.

## `POST /auth/otp/verify`

Request: `{ "phone": "...", "code": "123456", "mode": "login" | "signup" }`, plus for `signup`
`name`, `email`, `customer_type` (`individual` / `business`), `business_name` (required for a
business) and `gstin` (optional). They are ignored for `login`. Handled by `CompleteSignInAction`.

- **login** needs an existing account. With none it answers `ACCOUNT_NOT_FOUND` (422,
  `errors.name`) - only after the code was checked, so it tells nothing to someone who
  does not own the number - and **the code stays live**: the client asks for the sign-up
  fields and verifies the same code again as `signup`.
- **signup** creates the account, or signs in a number that already has one (its record is
  kept). An email on another account answers `EMAIL_IN_USE` and leaves the code live.

The code is consumed only once a customer is returned.

Response `201`: the Sanctum token, its expiry in both shapes, and the user.

Refusals: `OTP_INVALID` (wrong code, no live code, or a code issued for another
number), `OTP_EXPIRED`, `OTP_ATTEMPTS_EXCEEDED`, `CUSTOMER_DISABLED`, `ACCOUNT_NOT_FOUND`, `EMAIL_IN_USE`.

## Identity

The **mobile number** is the account (`users.phone`, unique, 10 digits). `MobileNumber::normalise()`
runs before any lookup, so `+91 98765 43210` cannot become a second account. `users.email` is
unique and required, as a contact.

`PATCH /me` edits the name and the email. It does **not** accept the number: moving an account
to a new number means proving ownership of it, which a profile form cannot do.

Customers from before 24-12-2026 sign in with the number saved on their account. One who never
saved a number cannot sign in, and signing up again with the same email is refused.

## Admin-tunable rules

The `otp` settings group, edited in the panel:

| Key | Default | Range |
|---|---|---|
| `otp.code_length` | 6 | 4-8 |
| `otp.ttl_minutes` | 10 | 1-60 |
| `otp.resend_seconds` | 60 | 15-600 |
| `otp.max_attempts` | 5 | 1-10 |
| `otp.message` | copy with `{code}` and `{minutes}` | must keep `{code}` |

`OtpPolicy` clamps every value on read, so a row edited straight in the database cannot
produce a three-digit code or a code that lives for a day. The validation rules in
`SettingRules` are the first line; the clamp is the last.

The code's length is read by the validation rules too, so changing it in the panel does
not start refusing every code the next day.

## Sending

The code is sent **synchronously**, not queued: a customer is sitting on the verify
screen waiting for it, and a queue with no worker running - the normal state of a shared
host - would leave them waiting with nothing in the log to say why.

It goes through [WhatsApp](../06-integrations/whatsapp.md).

## Token lifecycle

Sanctum tokens do not expire by default, which is wrong for a mobile app - a stolen token
would be valid forever. So:

- Access tokens carry an expiry
- `POST /auth/refresh` rotates the token (issue first, then delete the old one)
- `POST /auth/logout` revokes only the token that made the request
- Logout also deregisters the FCM device token when the client sends it

## Web

The Blade storefront is two screens - mobile number, then code - and uses the **same** Actions
as the API, so web and app cannot diverge on how a code is issued, how many guesses it
survives, or whether a disabled account may sign in.

The number is held in the session between the screens (`PendingSignIn`) and is never
a form field on the second one. `POST /login/resend` asks for another code; the button
starts disabled from the server's own cooldown figure and the Action refuses an early
resend regardless, so a customer with no JavaScript is never locked out and one who
edits the DOM gains nothing.

This is why the prototype's email-and-password login and register pages are not carried
over - a code entry screen is designed in the FLOREX visual language instead.

## Deleting the account

`POST /me/deletion/code` (no body) answers `{resend_in, expires_in_minutes, code_length}`;
`POST /me/deletion` takes `{code}`. The number is the account's own, never one from the request. Refusals:
`ACCOUNT_HAS_OPEN_ORDERS` on both, and the `OTP_*` codes above. Afterwards every token is dead and the number
can sign up again as a new customer. The website has the same at `/delete-account`.

## Local development

`AUTH_TEST_SIGN_IN_CODE=123456` in `.env` signs in on `local` with nothing sent.

## Guest access

Catalogue browsing, PIN checking and cart building work **unauthenticated**. A customer
signs in only at checkout, and the guest cart is merged at that point.

## Approval

A signed-in customer may still be waiting for approval. `GET /me` carries `approval_status`,
`approval_message` and `approval_note`. Until it is `approved`:

- every price, `mrp` is `null` and `discount_percent` is `0`; a price sort or price range is ignored
- `/cart*`, `/orders/quote` and `POST /orders` answer `403 APPROVAL_REQUIRED` (a guest gets 401)

While it is `info_requested`, `PATCH /me` also needs `customer_type`, `business_name` (for a business)
and takes `gstin`.
