# Customers - Schema

## `users`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | |
| `email` | string | **unique, required** - the identity. Lower-cased and trimmed before any lookup |
| `name` | string | collected on first verification, optional then |
| `phone` | string(15), nullable | optional delivery contact, unique where given. **Not** a credential |
| `avatar` | string, nullable | profile photo, public path from `ImageStore` (`uploads/avatars/...`). **Not** mass assignable. Added by `2026_12_18_120000_add_avatar_to_users` |
| `is_active` | boolean | admin can disable a customer |
| `last_login_at` | timestamp, nullable | |
| `deleted_at` | timestamp, nullable | the customer deleted the account (D-27a). The row stays, emptied. Not a soft-delete scope: old orders still find it. Not mass assignable. Added by `2026_12_25_150100_add_deleted_at_to_users` |
| timestamps | | IST wall clock, see conventions.md |

**No `password` column** and no `firebase_uid`: the default Laravel users migration is
rewritten before anything depends on it, and `2026_12_08_110000_switch_users_to_email_identity`
moved the identity from the phone number to the address (D4). Rows with no address were
backfilled to `customer<id>@no-email.invalid` rather than deleted - an account with orders
against it must not disappear because the identity column changed, and such an account
cannot sign in until an admin sets a real address, which is correct.

## `phone_otps`

The whole of authentication. See [authentication.md](../../03-api/authentication.md).

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | |
| `email` | string, indexed | **not** a foreign key: a first-time customer has no `users` row yet |
| `code_hash` | string | a hash, never the digits |
| `expires_at` | timestamp | default 10 minutes, admin-tunable |
| `attempts` | tinyint | wrong guesses; the cap ends the code |
| `consumed_at` | timestamp, nullable | set on use, and when a newer code replaces this one |
| `ip` | string(45), nullable | who asked - the audit trail for a misused send form |
| timestamps | | `created_at` drives the resend cooldown |

Index on `(email, id)`: both verification and the cooldown read the newest row for one
address. Rows are kept after use - `consumed_at` is what makes a code single-use, and the
row is the only record that a code was asked for at all.

## `addresses`

| Column | Type | Notes |
|---|---|---|
| `user_id` | FK | cascade on delete |
| `label` | string | Home, Office |
| `recipient_name` | string | |
| `recipient_phone` | string | required - this is the number a delivery is called on |
| `full_address` | text | the **Address** field: house or flat, building and street |
| `area` | string | Area / Locality |
| `city` | string | City / Village |
| `landmark` | string, nullable | the only optional field |
| `district` | string(80), nullable | null on addresses saved before 17-12-2026 |
| `state` | string | |
| `pincode` | string(6) | validated against `service_pincodes` at order time |
| `house_number`, `street` | string, nullable | **legacy**. No form writes them; kept so nothing already saved is lost (D19) |
| `is_default` | boolean | only one per user |

## `device_tokens`

| Column | Type | Notes |
|---|---|---|
| `user_id` | FK | |
| `token` | string | **unique**, FCM registration token |
| `platform` | enum | `android`, `ios`, `web` |
| `app_version` | string, nullable | used by the version gate |
| `last_seen_at` | timestamp | stale tokens pruned |

## Models

- `User` - relationships to addresses, orders, reviews, device tokens, wishlist. Casts
  only. **No query scopes containing business rules.**
- `PhoneOtp` - no relationship to `User` by design (a code can precede the account).
  Offers `isExpired()`, `isConsumed()`, `hasAttemptsLeft()` and `cooldownRemaining()`,
  and deliberately no accessor that could put the code back into a view or a log.
- `Address` - belongs to user.
- `DeviceToken` - belongs to user.

## Approval (D21)

`users.approval_status`: `pending` (default) | `info_requested` | `approved` | `rejected` | `suspended`.
`users.approval_note`: the last message staff wrote to the customer. Neither is mass assignable.

`customer_approvals`: `user_id`, `admin_user_id` (null = the customer answered a request), `from_status`,
`to_status`, `note`, timestamps. One row per change.
