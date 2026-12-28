# Razorpay Integration

Business rule 3: every order is paid online and the payment is **verified server-side** - UPI,
card and net banking. There is no other payment method (D22).

Built on 24-12-2026 and tested against a fake Razorpay only. **It has never run against the real
service** - see "Before going live".

## How it is called

`Payments\Contracts\PaymentGateway`, implemented by `Services\RazorpayGateway` with Laravel's HTTP
client. No `razorpay/razorpay` package: four calls do not need a dependency.

| Call | Razorpay |
|---|---|
| `createOrder` | `POST /v1/orders` - paise, INR, `receipt` = `order_number`, automatic capture |
| `fetchPayment` | `GET /v1/payments/{id}` |
| `paymentsForOrder` | `GET /v1/orders/{id}/payments` |
| `refund` | `POST /v1/payments/{id}/refund` with `X-Refund-Idempotency` |

- Timeouts: 5 s to connect, 10 s in all.
- **Never call it inside a DB transaction or while holding a row lock.** The test fake fails any test
  that does.
- Errors are a `PaymentGatewayException` with Razorpay's own text; no key can reach a log.
- Razorpay refuses a `receipt` it has seen. The unpaid order already opened for it is then looked up
  and reused. So one Razorpay account per database: a reset database that starts again at FX10001
  meets its old receipts.

## Configuration

`.env` only - never in settings, never in the database, never in client code. `RazorpayConfig` is
the only class that reads it.

| Key | Meaning |
|---|---|
| `RAZORPAY_ENABLED` | `true` opens real payment, with the keys. Keys alone open nothing |
| `RAZORPAY_KEY_ID` | public; the only one a client receives. `rzp_test_` or `rzp_live_` is the mode |
| `RAZORPAY_KEY_SECRET` | signs payments; server only |
| `RAZORPAY_WEBHOOK_SECRET` | made up by us, typed into the Razorpay dashboard too. Blank refuses every webhook |
| `RAZORPAY_BYPASS` | test only, default `false` - below |

Run `php artisan config:cache` after a change where config is cached, and restart the queue worker.

## Bypass (D23) - until the keys arrive

`RAZORPAY_BYPASS=true` lets orders through without a payment. No keys or `RAZORPAY_ENABLED` needed.

- Right after placement the server records a verified payment - method `test`, reference
  `bypass_<order number>`, full amount - and `MarkOrderPaidAction` runs, so confirmation, stock and
  alerts happen as normal.
- Only configuration decides it. No request field does, and Pay now never records a test payment.
- Razorpay is never called. Refunding a test payment completes locally, also after bypass is off.
- Checkout and the order page say "Test mode", the admin payment box "Test payment - no money taken".
- **Ignored, with a warning in the log, when the key id starts with `rzp_live_`.**
- **It must be `false` for real customers**: every order would be confirmed for free.

## Units

Razorpay denominates in **paise**, and so does FLOREX. No conversion, no rounding.

## Flow

```
1. PlaceOrderAction creates the order (awaiting_confirmation, payment pending) and commits
2. CreateRazorpayOrderAction opens the Razorpay order and a `payments` row (created)
3. The client opens Razorpay (Flutter plugin, or Checkout.js on the web)
4. The customer pays
5a. Client returns   -> POST /payments/verify  -> signature, then the payment itself is checked
5b. Webhook arrives  -> POST /webhooks/razorpay -> signature, then queued
5c. Neither          -> reconciliation asks Razorpay
6. SettlePaymentAction: the order is paid and confirmed (MarkOrderPaidAction)
```

If step 2 fails the order is still placed and waits; Pay now tries again
(`POST /orders/{orderNumber}/pay`) until the payment window (`orders.payment_window_minutes`) ends.

5a, 5b and 5c are all idempotent and may land in any order.

## Why the webhook is mandatory

Mobile clients die mid-payment far more often than browsers - the app is killed, the network drops,
the customer never returns from their UPI app. Without the webhook those orders stay unpaid while
the customer has been charged.

## Signature verification

- Payment: HMAC SHA256 of `razorpay_order_id|razorpay_payment_id` with the key secret
- Webhook: HMAC SHA256 of the **raw** body with the webhook secret
- `hash_equals`; a blank secret never verifies
- A valid signature is not enough: the payment must be captured, in INR, for the order's exact amount

## Webhook endpoint

`POST https://<domain>/api/v1/webhooks/razorpay`

- Public, signature-mandatory: 400 `WEBHOOK_SIGNATURE_INVALID` when wrong or the secret is not set
- Stored in `webhook_events` (unique `x-razorpay-event-id`), answered 200, processed on the queue
- A processed event is a no-op when repeated; one that failed is marked unprocessed and runs again
  from the queue's own retries, `queue:retry`, or a new delivery

Events to select: `payment.captured`, `payment.failed`, `refund.processed`, `refund.failed`.

## Refunds

`IssueRefundAction` records a pending refund inside the cancelling transaction. After the commit
`SendRefundJob` sends it (5 tries; out of tries, staff are emailed and it stays pending). `refund.processed` closes it and turns the order from
`refund_pending` to `refunded`. A failed refund is logged and shown as failed on the
order and payment pages, and the order keeps reading `refund_pending`: check it in the Razorpay dashboard,
then refund again on the payment's page. That makes a new refund with its own idempotency key.

The amount comes from `payments.amount_paise`. Cash from an old COD order is never sent.

A refund started in the Razorpay dashboard has no row here: it is logged and not recorded.
The payment's page then still offers a refund; Razorpay refuses to return more than was paid.

## Reconciliation

`florex:payments:reconcile` every 5 minutes for orders still waiting, hourly with `--all` for ended
orders of the last 24 hours. `ExpireUnpaidOrdersAction` also checks each order just before expiring
it, and Pay now before opening a payment.

## Website

`public/js/razorpay-checkout.js` (plain file, not in the Vite bundle) with
`storefront/order/payment.blade.php`. The Content-Security-Policy allows `checkout.razorpay.com`,
`api.razorpay.com` and `lumberjack.razorpay.com`. Razorpay publishes no CSP list; these come from
its checkout script on 24-12-2026. A blocked host shows in the browser console.

## Before going live

1. Test keys, `RAZORPAY_ENABLED=true`, `RAZORPAY_BYPASS=false`, webhook registered in test mode.
2. On the website and the app: pay by UPI and card, a failed card, close the window, pay again.
3. Close the browser right after paying: the webhook alone must confirm the order.
4. Cancel a paid order: the refund must reach `refunded`.
5. Then the live keys and a live-mode webhook with its own secret.
