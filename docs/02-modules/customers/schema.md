# Customers - Schema

## `users`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | |
| `phone` | string(15) | **unique**, the identity. E.164 without plus, or 10-digit |
| `firebase_uid` | string | **unique**, from the verified token |
| `name` | string | collected after first verification |
| `email` | string, nullable | optional, **not** unique-required |
| `is_active` | boolean | admin can disable a customer |
| `last_login_at` | timestamp, nullable | |
| timestamps | | UTC |

**No `password` column.** The default Laravel users migration is rewritten before
anything depends on it.

## `addresses`

| Column | Type | Notes |
|---|---|---|
| `user_id` | FK | cascade on delete |
| `label` | string | Home, Office |
| `recipient_name` | string | |
| `recipient_phone` | string | may differ from the account phone |
| `pincode` | string(6) | validated against `service_pincodes` at order time |
| `area` | string | area / locality |
| `landmark` | string, nullable | optional in the prototype |
| `full_address` | text | |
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
- `Address` - belongs to user.
- `DeviceToken` - belongs to user.
