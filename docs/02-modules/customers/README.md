# Customers Module

Namespace `Florex\Customers`.

Owns the customer identity, their saved delivery addresses, and their mobile device
tokens for push notifications.

## Responsibility

- Users keyed by **phone number**, created on first successful Firebase verification
- Saved addresses with a default
- FCM device token registry

## Not its responsibility

- Verifying the phone (Firebase does that; see [`../../06-integrations/firebase.md`](../../06-integrations/firebase.md))
- Issuing Sanctum tokens (the auth controller does, after this module finds-or-creates the user)
- Sending notifications (the `Notifications` module)

## Key rule

**No passwords.** Phone is the unique identifier, email is optional, and there is no
password column. A user record is created by `FindOrCreateUserAction` using only the
verified claims from a Firebase ID token.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
