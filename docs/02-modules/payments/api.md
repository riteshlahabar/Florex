# Payments - API

Prefix `/api/v1`.

| Method | Path | Auth | Purpose |
|---|---|---|---|
| `POST` | `/payments/verify` | Sanctum | Verify the SDK result after the customer pays |
| `GET` | `/payments/{orderNumber}` | Sanctum | Payment status for an order, user-scoped |
| `POST` | `/webhooks/razorpay` | **none** | Razorpay webhook - signature-verified instead |

The Razorpay order itself is created by `POST /orders`, so there is no separate create
endpoint for the client to call.

## `POST /payments/verify`

Request: `razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`.

On success the order has moved to `awaiting_confirmation`. The response must make clear
the order is **received, not confirmed** - business rule 5.

Idempotent: calling it twice returns the same result.

## `POST /webhooks/razorpay`

- No Sanctum token. Authenticated by the **webhook signature**, verified server-side
- CSRF-exempt, signature-mandatory
- Returns `200` quickly and processes on a queue, so Razorpay does not retry on a slow
  handler
- Replays are no-ops thanks to the unique `event_id`

## Error codes

| Code | HTTP | Meaning |
|---|---|---|
| `PAYMENT_SIGNATURE_INVALID` | 422 | Signature mismatch - the order stays unpaid |
| `PAYMENT_ALREADY_VERIFIED` | 200 | Idempotent repeat, not an error |
| `PAYMENT_FAILED` | 422 | Gateway reported failure |
| `WEBHOOK_SIGNATURE_INVALID` | 400 | Rejected before any processing |

## What the client is never trusted for

The client cannot tell the backend that a payment succeeded. It can only hand over the
gateway signature, which the server verifies. A missing `verified_at` means unpaid, no
matter what the app displayed.
