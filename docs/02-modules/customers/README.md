# Customers Module

Namespace `Florex\Customers`.

Owns the customer identity, the one-time sign-in codes, their saved delivery addresses,
and their mobile device tokens for push notifications.

## Responsibility

- Users keyed by **email address**, created on first successful code verification
- Issuing, emailing and verifying the one-time sign-in code (`email_otps`)
- Saved addresses with a default
- FCM device token registry

## Not its responsibility

- Sending anything other than the sign-in code (the `Notifications` module owns the
  templates, channels and logs; the mail transport itself is
  [`App\Support\Mail\RuntimeMailConfig`](../../06-integrations/mail.md))
- Issuing Sanctum tokens (the auth controller does, after this module verifies the code
  and finds-or-creates the user)

## Key rule

**No passwords.** The email address is the unique identifier, the phone number is
optional and is a delivery contact, and there is no password column. A user record is
created by `FindOrCreateUserAction` from the address that `VerifyEmailOtpAction`
returned - never from a request field. See [D4](../../00-overview/decisions.md) and
[authentication.md](../../03-api/authentication.md).

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
