# Payments - Actions

`Support\RazorpayConfig` decides open / bypass / live; `Support\RazorpaySignature` checks both
signatures. Integration detail: [razorpay.md](../../06-integrations/razorpay.md).

## Taking a payment

| Action | Does |
|---|---|
| `StartOrderPaymentAction` | Last step of `Orders\FinalizeCheckoutAction`, after the order is committed: the Razorpay order, or the test payment in bypass |
| `CreateRazorpayOrderAction` | Opens a Razorpay order for `total_paise` and its `payments` row (`created`, `verified_at` null), or reuses the open one. Null when Razorpay cannot be reached |
| `RecordTestPaymentAction` | Bypass only (D23): verified payment with method `test`, then `MarkOrderPaidAction` |
| `DescribeOrderPaymentAction` | The `payment` block clients open Razorpay with ([api.md](api.md)) |

Pay now is `Orders\PayOrderAction`: it checks the order, reconciles, then uses the two above.

## Deciding it is paid

| Action | Does |
|---|---|
| `VerifyPaymentAction` | The client's return. Scoped to the owner, checks the signature, then asks Razorpay for the payment |
| `ReceiveWebhookAction` | Checks the raw-body signature, stores the event, queues `ProcessWebhookEventJob` |
| `HandleWebhookEventAction` | Dispatches a stored event; marks it processed only when that succeeded |
| `ReconcileOrderPaymentAction` | Asks Razorpay whether one unpaid order was paid after all |
| `ReconcilePaymentsAction` | The scheduled sweep over unverified payments |
| `SettlePaymentAction` | **The one place a payment is verified.** Captured, INR, exact amount, right Razorpay order; then row and order change in one transaction |
| `RecordPaymentFailureAction` | `payment.failed`: payment and order read failed, never when already verified |

A payment is paid only when `verified_at` is set. Failed attempts leave the Razorpay order open.

## Giving it back

| Action | Does |
|---|---|
| `CreateRefundAction` | **The one place a refund starts.** Given a payment whose row the caller has locked: a pending refund of all that is left (`Support\RefundableAmount`), with who asked; queues `SendRefundJob` for after the commit. Null when nothing is left |
| `IssueRefundAction` | Called by `Orders` when a paid order is cancelled or rejected, inside its transaction: locks the payment, then the above |
| `Orders\RefundPaymentAction` | Staff refund one payment, from its page or "Refund late payment" on the order. Checks `PaymentRefundRule` under the locks |
| `SendRefundAction` | Sends it with an idempotency key; completes a test payment's refund locally; skips cash |
| `RecordRefundOutcomeAction` | Razorpay's answer or webhook. Processed is final and calls `Orders\MarkOrderRefundedAction` |

**Lock order:** payment, refund, order. Whoever refunds locks the payment row first, so two requests
cannot both find the money still there. The payment is locked by its id only, never by a search.

## Old cash payments

Cash on delivery was removed on 24-12-2026 (D22). `payments` and `refunds` rows with method `cash`
stay and are shown on the order page; nothing writes a cash payment any more. Cancelling an old
order whose cash was collected still records a pending refund with method `cash`, so it is never
sent to Razorpay.
