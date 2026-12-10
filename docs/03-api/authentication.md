# Authentication

**An email one-time code on both web and app**, exchanged for a Sanctum token. No
passwords anywhere. FLOREX issues and emails the code itself. See
[D4](../00-overview/decisions.md).

## Flow

```
1. Client collects the email address
2. POST /api/v1/auth/otp/send  -> FLOREX generates a code, stores its HASH, emails it
3. Customer reads the code and types it
4. POST /api/v1/auth/otp/verify with { email, code, mode, name? }
5. VerifyEmailOtpAction checks the code against the row issued for THAT address
6. The Action RETURNS the verified address; that return value is the identity
7. CompleteSignInAction finds the customer (login) or finds/creates them (signup)
8. Laravel issues a Sanctum token
9. All later calls use the Sanctum token
```

The address in the request body is only ever used to *find* the code row. What
identifies the customer is the address `VerifyEmailOtpAction` returns. A controller that
passed the request field straight into `FindOrCreateUserAction` would be a sign-in as
anyone, for anyone.

## What protects a six-digit number

| Guard | Where | Why |
|---|---|---|
| Stored as a hash (`Hash::make`) | `email_otps.code_hash` | A database dump hands over no live session |
| Constant-time compare (`Hash::check`) | `VerifyEmailOtpAction` | A wrong code cannot be narrowed by timing |
| Single use (`consumed_at`) | `VerifyEmailOtpAction` | A code read off a screenshot is spent |
| One live code per address | `retireOutstanding()` on issue | Two valid codes is two chances for a shoulder-surfer |
| Attempt cap (default 5) | `attempts` column | 10^6 guesses is minutes of scripting, otherwise |
| Per-address cooldown (default 60s) | `SendEmailOtpAction` | Stops the form being used to post email at somebody |
| Per-IP throttle (8/min) | `throttle:auth` | The outer guard, for an attacker with many addresses |
| `random_int` digits | `SendEmailOtpAction` | A credential must not come from a predictable source |
| Identical answer for any address | `sendOtp` | Sign-in is not an account-enumeration oracle |

The code never appears in a response, a log line or a database column.

## `POST /auth/otp/send`

Request: `{ "email": "asha@example.com" }`

Response `200`:

```json
{ "data": { "resend_in": 60, "expires_in_minutes": 10, "code_length": 6 } }
```

The same body whether or not the address has an account - a first-time customer is
signed up by this same flow.

Refusals: `OTP_THROTTLED` (carries `error.retry_after` in seconds), `OTP_SEND_FAILED`
when the mail server would not take it, `VALIDATION_FAILED` on the address.

## `POST /auth/otp/verify`

Request: `{ "email": "...", "code": "123456", "mode": "login" | "signup" }`, plus `name`
(required for `signup`, ignored for `login`). Handled by `CompleteSignInAction`.

- **login** needs an existing account. With none it answers `ACCOUNT_NOT_FOUND` (422,
  `errors.name`) - only after the code was checked, so it tells nothing to someone who
  does not own the mailbox - and **the code stays live**: the client asks for a name and
  verifies the same code again as `signup`.
- **signup** creates the account from `name`, or signs in an address that already has one
  (its name is kept - the customer may have corrected it).

The code is consumed only once a customer is returned.

Response `201`: the Sanctum token, its expiry in both shapes, and the user.

Refusals: `OTP_INVALID` (wrong code, no live code, or a code issued for another
address), `OTP_EXPIRED`, `OTP_ATTEMPTS_EXCEEDED`, `CUSTOMER_DISABLED`, `ACCOUNT_NOT_FOUND`.

## Identity

The **email address** is the account (`users.email`, unique, required). `users.phone` is
nullable and is a contact number, not a credential; the number an order is delivered to
lives on the order itself. Addresses are lower-cased and trimmed before any lookup
(`Florex\Customers\Support\EmailAddress`), so `Asha@Gmail.com` cannot become a second
account.

`PATCH /me` edits the name and the contact number. It does **not** accept the email
address: moving an account to a new inbox means proving ownership of that inbox, which
a profile form cannot do.

## Admin-tunable rules

The `otp` settings group, edited in the panel:

| Key | Default | Range |
|---|---|---|
| `otp.code_length` | 6 | 4-8 |
| `otp.ttl_minutes` | 10 | 1-60 |
| `otp.resend_seconds` | 60 | 15-600 |
| `otp.max_attempts` | 5 | 1-10 |
| `otp.email_subject` | Your FLOREX sign-in code | - |
| `otp.email_body` | copy with `{code}` and `{minutes}` | - |

`OtpPolicy` clamps every value on read, so a row edited straight in the database cannot
produce a three-digit code or a code that lives for a day. The validation rules in
`SettingRules` are the first line; the clamp is the last.

The code's length is read by the validation rules too, so changing it in the panel does
not start refusing every code the next day.

## Sending

The code is sent **synchronously**, not queued: a customer is sitting on the verify
screen waiting for it, and a queue with no worker running - the normal state of a shared
host - would leave them waiting with nothing in the log to say why.

The mailbox comes from the `mail` settings group, not `.env`. See
[mail.md](../06-integrations/mail.md).

## Token lifecycle

Sanctum tokens do not expire by default, which is wrong for a mobile app - a stolen token
would be valid forever. So:

- Access tokens carry an expiry
- `POST /auth/refresh` rotates the token (issue first, then delete the old one)
- `POST /auth/logout` revokes only the token that made the request
- Logout also deregisters the FCM device token when the client sends it

## Web

The Blade storefront is two screens - address, then code - and uses the **same** Actions
as the API, so web and app cannot diverge on how a code is issued, how many guesses it
survives, or whether a disabled account may sign in.

The address is held in the session between the screens (`florex.otp_email`) and is never
a form field on the second one. `POST /login/resend` asks for another code; the button
starts disabled from the server's own cooldown figure and the Action refuses an early
resend regardless, so a customer with no JavaScript is never locked out and one who
edits the DOM gains nothing.

This is why the prototype's email-and-password login and register pages are not carried
over - a code entry screen is designed in the FLOREX visual language instead.

## Local development

`MAIL_MAILER=log` (the seeded default) writes the email, code and all, to
`storage/logs/laravel.log`. No SMTP server, no third-party project and no real inbox is
needed to walk the whole flow.

## Guest access

Catalogue browsing, PIN checking and cart building work **unauthenticated**. A customer
signs in only at checkout, and the guest cart is merged at that point.
