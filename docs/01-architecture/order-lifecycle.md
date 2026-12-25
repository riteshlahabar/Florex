# Order Lifecycle

The state machine that encodes business rules 3 and 5.

## Current states (separated 13-12-2026, extended 25-12-2026)

The code is `Orders\Enums\OrderStatus`; payment status is separate (`PaymentStatus`). Where the
older sections below differ, this one is right.

| From | May become |
|---|---|
| `awaiting_confirmation` | `confirmed`, `rejected` (no longer used), `cancelled`, `expired` |
| `confirmed` | `processing`, `cancelled` |
| `processing` | `quality_check`, `packed`, `cancelled` |
| `quality_check` | `packed`, `cancelled` |
| `packed` | `delivery_assigned`, `dispatched`, `cancelled` |
| `delivery_assigned` | `dispatched`, `cancelled` |
| `dispatched` | `delivered`, `delivery_failed` |
| `delivery_failed` | `cancelled` |
| `delivered` | `completed` |
| `completed`, `rejected`, `cancelled`, `expired` | nothing: closed |

- **Quality check and delivery assigned may be skipped**, so orders already in progress carry on.
- **Delivery failed** is still an active order: staff must follow it up. Today it can only be
  cancelled. Trying again and rescheduling come with delivery staff (scope point 11), which adds
  its transition here.
- **Completed** closes a delivered order. It is set by hand and sends no message. The customer may
  still review the products.
- The scope document's Payment Pending / Failed and Refund Initiated / Refunded are payment
  statuses, and Cancellation Requested is `orders.cancellation_requested_at`, not order statuses.
- The API reports the four newer statuses as the step the app knows (`OrderStatus::apiValue()`), see
  [orders/api.md](../02-modules/orders/api.md#status-wording).

## Happy path (before 13-12-2026)

```
pending_payment
   -> paid                     payment signature verified server-side (rule 3)
   -> awaiting_confirmation    FLOREX has not yet accepted the order (rule 5)
   -> confirmed                an admin accepted it
   -> preparing
   -> out_for_delivery
   -> delivered
```

## Branches (before 13-12-2026)

```
pending_payment  -> payment_failed          gateway failure or abandonment
awaiting_confirmation -> rejected           stock or date unavailable -> refund
confirmed        -> cancelled               customer or admin cancels -> refund
rejected         -> refunded
cancelled        -> refunded
```

## Why `awaiting_confirmation` exists

Business rule 5: *"Final stock and date availability are confirmed by FLOREX before order
acceptance."* A paid order is **not** a confirmed sale. Payment succeeding only moves the
order into a queue a human reviews.

This has three consequences that are easy to get wrong:

1. **Customer copy must not say "confirmed"** while the order is awaiting confirmation.
   The wording is "order received" or "awaiting confirmation".
2. **Rejection must refund.** It is a paid order, so rejecting it without a Razorpay
   refund leaves the customer out of pocket.
3. **The slot reservation is held** during `awaiting_confirmation` and released on
   rejection or cancellation, otherwise capacity leaks.

## Status transitions and side effects

| Transition | Side effects |
|---|---|
| `-> pending_payment` | Slot counter incremented under lock; cart snapshotted |
| `-> paid` | Payment row verified; notification: payment success |
| `-> awaiting_confirmation` | Notification: order received; admin alert raised |
| `-> confirmed` | Notification: order confirmed; day-before reminder scheduled |
| `-> rejected` | Refund issued; slot counter released; notification with reason |
| `-> cancelled` | Refund issued; slot counter released; notification |
| `-> out_for_delivery` | Notification |
| `-> delivered` | Notification; review request queued |
| `-> payment_failed` | Slot counter released |

Every transition writes a row to `order_status_history` with actor and note - that table
is what the customer tracking page renders. The actor is shown to staff only.

## Guards

- Transitions are validated against an allow-list; illegal jumps throw.
- Only admins may confirm, reject or advance fulfilment states.
- A customer may cancel only while the order is in `awaiting_confirmation` or `confirmed`
  (the cutoff is a setting).
- Refund amount is always taken from the recorded `payments.amount_paise`, never
  recalculated from the cart.
