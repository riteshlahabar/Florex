# Firebase Integration

Used for **FCM push notifications only**. Firebase no longer authenticates anyone -
sign-in is an email one-time code FLOREX issues itself (D4, revised 08-12-2026). See
[mail.md](mail.md) and [authentication.md](../03-api/authentication.md).

## Package

`kreait/firebase-php` - the Firebase Admin SDK for PHP. Kept for FCM; the ID-token
verification it was also chosen for is gone.

## What was removed, and why it is listed here

The auth path used to be: Firebase sends an OTP SMS, the client posts the resulting ID
token, the server verifies it against Google's public keys and reads `phone_number` from
the verified claims. All of it - `VerifiesFirebaseTokens`, `KreaitFirebaseVerifier`,
`LocalFakeFirebaseVerifier`, `VerifiedFirebaseUser`, `POST /auth/firebase`,
`FIREBASE_LOCAL_FAKE` and the `users.firebase_uid` column - is deleted, not disabled.

It is written down because the rule it enforced still matters in its new form: identity
comes from something the server verified, never from a field in the request body. Today
that is the address `VerifyEmailOtpAction` returns.

## FCM

Device tokens are registered at `POST /devices` and stored by the `Customers` module.
Push payloads carry an `action` object for deep-linking from a cold start. Invalid tokens
reported by FCM are pruned on a schedule.

`FirebasePushSender` treats a partial failure as a success: if one of three handsets
rejects the message, the customer was still told.

## Configuration

`.env`:

```
FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json
FIREBASE_PROJECT_ID=
FCM_SERVER_KEY=
```

The service account JSON is **never committed**. It sits in `storage/app/firebase/`,
which is gitignored.

A missing credential now degrades only push: the FCM channel logs a failed row and the
email and in-app channels still reach the customer. Sign-in is unaffected, which is the
practical gain from the change - login no longer waits on the client's Firebase project.

## Needed from the client

- A Firebase project (Phone Auth no longer needs enabling)
- The service account JSON
- Android SHA-1 / SHA-256 fingerprints and iOS APNs setup - app-side work for push
