# Payments - API

Prefix `/api/v1`. All but the webhook need a Sanctum token and an approved customer, and answer 404
for somebody else's order or payment.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/orders` | Places the order and opens its payment |
| `POST` | `/orders/{orderNumber}/pay` | Pay now, or again, inside the payment window |
| `POST` | `/payments/verify` | Hands over what Razorpay returned |
| `GET` | `/payments/{orderNumber}` | The payment as the server knows it |
| `POST` | `/webhooks/razorpay` | Razorpay only - signature instead of a token |

Pay now and verify share the `payment` limiter: 10 a minute per customer.

## The `payment` block

`POST /orders` (201) and `POST /orders/{orderNumber}/pay` (200) return the order's fields in `data`
as always, with `data.payment` added:

```json
{
  "required": true,
  "test_mode": false,
  "gateway": "razorpay",
  "key_id": "rzp_test_xxx",
  "razorpay_order_id": "order_xxx",
  "amount_paise": 84500,
  "currency": "INR",
  "order_number": "FX10248",
  "name": "FLOREX",
  "prefill": { "name": "Asha", "email": "asha@example.com", "contact": "+919822001100" },
  "expires_at": "2026-12-24T18:45:00+05:30"
}
```

| Field | Notes |
|---|---|
| `required` | `false`: nothing left to pay. `key_id`, `razorpay_order_id` and `expires_at` are then null |
| `razorpay_order_id` | null while `required` is true: Razorpay could not be reached. Offer Pay now |
| `test_mode` | `true` only for the bypass (D23), not for Razorpay's own test keys |
| `amount_paise` | the order total, also when nothing is left to pay |
| `expires_at` | ISO 8601; the end of the payment window |

`POST /orders/quote` has `payment_test_mode`: say that no money is taken when it is true.

## `POST /payments/verify`

Request: `razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`. Returns the updated order
(`data`, without `payment`). Idempotent.

## `GET /payments/{orderNumber}`

`order_number`, `status`, `status_label`, `payment_status`, `payment_status_label`,
`is_awaiting_payment`. Reads the database only.

## Error codes

| Code | HTTP | Meaning |
|---|---|---|
| `PAYMENT_VERIFICATION_FAILED` | 422 | Wrong signature, amount or currency, or the payment failed. The order stays unpaid |
| `PAYMENT_PENDING` | 422 | Genuine, but not captured yet or Razorpay cannot be asked. Poll `GET /payments/{orderNumber}`; do not pay again |
| `ORDER_ALREADY_PAID` | 422 | Pay now: nothing to pay |
| `ORDER_EXPIRED` | 422 | Pay now: the payment window is over |
| `ORDER_CANCELLED` | 422 | Pay now: cancelled or rejected |
| `ORDER_NOT_PAYABLE` | 422 | Pay now: an old COD order |
| `ONLINE_PAYMENT_UNAVAILABLE` | 422 | Payment is switched off, or bypass is on (Pay now only) |
| `WEBHOOK_SIGNATURE_INVALID` | 400 | Rejected before any processing |

## What the client is never trusted for

The client cannot tell the backend that a payment succeeded. It can only hand over the gateway
signature, which the server verifies before asking Razorpay for the payment itself.
