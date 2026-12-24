# Razorpay Integration

Business rule 3: every order is paid online and the payment is **verified server-side** - UPI,
card and net banking. There is no other payment method (D22), so until Razorpay is enabled and the
keys are set no order can be placed.

## Package

`razorpay/razorpay` PHP SDK.

## Configuration

`.env` only - never in settings, never in the database, never in client code:

```
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
RAZORPAY_MODE=test
```

## Units

Razorpay denominates in **paise**, and so does FLOREX. No conversion, no rounding - one
less place for money to go wrong.

## Flow

```
1. PlaceOrderAction creates the FLOREX order (pending_payment)
2. CreateRazorpayOrderAction creates the gateway order, receipt = order_number
3. Client opens the Razorpay SDK (Flutter plugin, or Checkout.js on web)
4. Customer pays
5a. Client returns -> POST /payments/verify  -> signature verified
5b. Webhook arrives -> POST /webhooks/razorpay -> signature verified
6. Either path moves the order to awaiting_confirmation (rule 5)
```

Steps 5a and 5b are **both** implemented, and both are **idempotent**. Whichever lands
second changes nothing.

## Why the webhook is mandatory

Mobile clients die mid-payment far more often than browsers - the app is killed, the
network drops, the customer switches to their UPI app and never returns. Without the
webhook those orders stay unpaid while the customer has been charged.

The webhook is the authoritative path. The verify call is a fast path for good-case UX.

## Signature verification

- Always server-side
- **Timing-safe comparison**
- On mismatch the order stays unpaid and the attempt is recorded
- A client-reported success is never trusted; `payments.verified_at` null means unpaid

## Webhook endpoint

`POST /api/v1/webhooks/razorpay`

- Public, CSRF-exempt, **signature-mandatory**
- Returns 200 fast and processes on a queue, so Razorpay does not retry a slow handler
- A `webhook_events` row with a unique `event_id` makes replays no-ops

Events handled: `payment.captured`, `payment.failed`, `refund.processed`.

## Refunds

Issued by `IssueRefundAction` when `Orders` rejects or cancels. Amount comes from the
recorded `payments.amount_paise`, **never recalculated** from the cart. Idempotent per
order.

Rejection without a refund leaves a paid customer out of pocket, so the refund sits inside
the rejection transaction boundary rather than being a follow-up task.

## Reconciliation

A scheduled `ReconcilePaymentsAction` queries Razorpay for payments stuck in `created`
past a timeout - the safety net for when both the client and the webhook fail.

## Needed from the client

Razorpay key id, key secret and webhook secret, for test and live. Webhook URL to register:
`https://<domain>/api/v1/webhooks/razorpay`.
