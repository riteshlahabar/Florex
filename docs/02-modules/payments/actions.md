# Payments - Actions

## `CreateRazorpayOrderAction`

Called at the end of `PlaceOrderAction`.

- Creates a Razorpay order for `total_paise`
- Stores a `payments` row with `status: created` and `verified_at: null`
- Returns the payload the client needs to open the SDK

Receipt reference is the FLOREX `order_number`, so gateway and application records line up
during reconciliation.

## `VerifyPaymentAction`

Called when the client returns from the SDK with `razorpay_order_id`,
`razorpay_payment_id` and `razorpay_signature`.

1. Recompute the expected signature with the key secret
2. Compare using a **timing-safe** comparison
3. On mismatch, record the attempt and throw - the order stays unpaid
4. On match, set `razorpay_payment_id`, `status`, `verified_at` and `raw_payload`
5. Raise `PaymentVerified`, which moves the order to `awaiting_confirmation` (rule 5)

**Idempotent**: a second call for an already-verified payment returns the existing result
and changes nothing.

## `HandleWebhookAction`

The authoritative path.

1. Verify the webhook signature against the webhook secret
2. Insert a `webhook_events` row - the unique `event_id` makes a replay a no-op
3. Dispatch on event type: payment captured, payment failed, refund processed
4. Reconcile against the local `payments` row

Runs for every event even if the client already called verify, because the client may
never have come back.

## `IssueRefundAction`

Called by `Orders` on rejection or cancellation.

- Amount comes from `payments.amount_paise`, **never recalculated** from the cart
- Creates the Razorpay refund, stores a `refunds` row
- Raises `RefundIssued`
- Idempotent per order - a repeated call does not refund twice

## `ReconcilePaymentsAction`

Scheduled. Finds `payments` rows left in `created` past a timeout and queries Razorpay for
their real state. This catches orders whose customer paid but whose client and webhook both
failed to land.

## Security notes

- Signature verification is **always** server-side with a timing-safe compare
- Keys live in `.env`, never in the database and never in client code
- The webhook route is exempt from CSRF but **not** from signature verification
- A payment is paid only when `verified_at` is set by one of these Actions

## Cash on delivery (built)

Called by `Orders`, inside its transaction, so Orders never touches the Payments repositories:

- `RecordCashPaymentAction` - writes collected COD cash as a captured `cash` payment.
- `FindPendingRefundAction` - the newest pending refund on an order.
- `CompleteCashRefundAction` - marks a cash refund processed (amount, date, admin, note) and
  the payment refunded when the whole amount went back; returns whether it was full.
