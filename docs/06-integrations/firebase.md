# Firebase Integration

Used for two things: **phone OTP authentication** and **FCM push notifications** - the
same project serves both.

## Package

`kreait/firebase-php` - the Firebase Admin SDK for PHP.

## What Firebase does, and what it does not

| Firebase | FLOREX backend |
|---|---|
| Sends the OTP SMS | Never generates or sends an OTP |
| Verifies the code | Verifies the resulting **ID token** |
| Returns an ID token (JWT) | Exchanges it for a Sanctum token |

There is no `otp_codes` table and no SMS gateway for login.

## Token verification - the critical path

The server must check, against Google public keys:

- Signature
- `aud` equals the project id
- `iss` matches the expected issuer
- `exp` not past
- `phone_number` claim present

**The phone number comes only from the verified claims.** Accepting a client-supplied
phone field would let anyone post someone else number and receive a valid session.

## Configuration

`.env`:

```
FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json
FIREBASE_PROJECT_ID=
FCM_SERVER_KEY=
```

The service account JSON is **never committed**. It sits in `storage/app/firebase/`, which
is gitignored.

## Needed from the client

- A Firebase project with Phone Auth enabled
- The service account JSON
- Android SHA-1 and SHA-256 fingerprints, and iOS APNs setup - app-side work

## Local development

Firebase **test phone numbers** with fixed codes are configured in the console, so
development and tests need no real SMS and no live project. This is why Phase 2 is not
blocked while the real project is set up.

## Web

The Blade storefront uses the Firebase JS SDK plus reCAPTCHA and posts to the same
`/api/v1/auth/firebase` endpoint. One user base, one auth path.

## FCM

Device tokens are registered at `POST /devices` and stored by the `Customers` module.
Push payloads carry an `action` object for deep-linking. Invalid tokens reported by FCM
are pruned on a schedule.

## Two things worth knowing

- Firebase bills phone verifications beyond a free allowance - worth checking current
  pricing against expected volume
- Firebase phone-auth SMS delivery in India is occasionally unreliable. Verification sits
  behind an interface so a gateway fallback can be added without rework
