# Payments - Schema

## `payments`

| Column | Notes |
|---|---|
| `order_id` | FK |
| `razorpay_order_id` | string, nullable, indexed - created before the customer pays; null for cash and test payments |
| `razorpay_payment_id` | string, nullable, **unique** - arrives on success; `bypass_<order number>` for a test payment |
| `razorpay_signature` | string, nullable - the signature that was verified; null when the webhook or reconciliation settled it |
| `amount_paise` | integer - **Razorpay also works in paise**, so no conversion |
| `status` | `created`, `authorized`, `captured`, `failed`, `refunded`. A `failed` row can still be paid: Razorpay takes another attempt on the same order |
| `method` | `upi`, `card`, `netbanking` - as reported by the gateway; `test` (bypass, D23), `cash` (old COD) |
| `raw_payload` | json - the full gateway response |
| `verified_at` | timestamp, nullable - set only after server-side verification |
| timestamps | UTC |

`verified_at` being null means **not paid**, regardless of what any client claimed.

`raw_payload` is retained for reconciliation and chargeback disputes.

## `refunds`

| Column | Notes |
|---|---|
| `payment_id` | FK |
| `razorpay_refund_id` | string, nullable, unique - null until Razorpay took the refund |
| `method` | `razorpay`, `test`, `cash` |
| `amount_paise` | integer - taken from the payment, never recalculated. All refunds that did not fail never exceed it |
| `status` | `pending`, `processed`, `failed` |
| `reason` | text - the order's rejection or cancellation reason, or what staff typed for a refund |
| `processed_by` | FK `admin_users`, nullable - who asked for it; null when a customer's cancellation did, and before 25-12-2026 |
| `processed_at` | timestamp, nullable |

## `webhook_events`

| Column | Notes |
|---|---|
| `event_id` | string, **unique** - the Razorpay event id |
| `event_type` | string |
| `payload` | json |
| `processed_at` | timestamp, nullable - null means not handled yet, so it may run again |

The unique `event_id` is what makes webhook handling **idempotent**. Razorpay retries
deliveries, and a replay must not refund or capture twice.

## Models

`Payment`, `Refund`, `WebhookEvent`. Casts and relationships only.

## A note on units

Razorpay denominates in paise, and so does FLOREX. There is no conversion step and no
rounding - one less place for money to go wrong.
