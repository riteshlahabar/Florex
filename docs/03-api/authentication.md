# Authentication

**Firebase phone OTP on both web and app**, exchanged for a Sanctum token. No passwords
anywhere. See [D4](../00-overview/decisions.md).

## Flow

```
1. Client collects the phone number
2. Firebase SDK sends the OTP and the customer enters it
3. Firebase verifies it and returns a Firebase ID token (JWT)
4. Client posts that token to POST /api/v1/auth/firebase
5. Laravel VERIFIES the JWT against Google public keys
6. Laravel reads phone_number and uid from the VERIFIED CLAIMS
7. FindOrCreateUserAction resolves the user
8. Laravel issues a Sanctum token
9. All later calls use the Sanctum token
```

FLOREX never generates or sends an OTP. There is no `otp_codes` table and no SMS gateway
for login.

## Verification requirements

`kreait/firebase-php` verifies, and the server must check:

| Check | Why |
|---|---|
| Signature against Google public keys | Proves Firebase issued it |
| `aud` equals the project id | Stops a token from another Firebase project |
| `iss` matches the expected issuer | |
| `exp` not past | Stops replay of an old token |
| `phone_number` present | A token without one cannot identify a customer |

**The phone number is taken only from the verified claims.** If the backend accepted a
client-supplied phone field, anyone could post someone else number and receive a valid
session. This is the single most important rule in the auth path.

## `POST /auth/firebase`

Request: `{ "id_token": "..." }`, plus optional `name` for a first-time customer.

Response: the Sanctum token, its expiry, and the user.

A disabled account (`is_active` false) is rejected here.

## Token lifecycle

Sanctum tokens do not expire by default, which is wrong for a mobile app - a stolen token
would be valid forever. So:

- Access tokens carry an expiry
- `POST /auth/refresh` rotates the token
- `POST /auth/logout` revokes the current token
- Logout also deregisters the FCM device token

## Web

The Blade storefront uses the Firebase JS SDK plus reCAPTCHA and hits the **same**
endpoint. One user base, one auth path, no passwords.

This is why the prototype email-and-password login and register pages are not carried
over - an OTP entry screen is designed in the FLOREX visual language instead.

## Local development

Firebase **test phone numbers** with fixed codes are configured in the Firebase console,
so development and automated tests need no real SMS and no live project.

## Guest access

Catalogue browsing, PIN checking and cart building work **unauthenticated**. A customer
signs in only at checkout, and the guest cart is merged at that point.
