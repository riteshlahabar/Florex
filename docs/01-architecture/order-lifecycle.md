# Order Lifecycle

The state machine that encodes business rules 3 and 5.

## Happy path

```
pending_payment
   -> paid                     payment signature verified server-side (rule 3)
   -> awaiting_confirmation    FLOREX has not yet accepted the order (rule 5)
   -> confirmed                an admin accepted it
   -> preparing
   -> out_for_delivery
   -> delivered
```

## Branches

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
is what the customer tracking page renders.

## Guards

- Transitions are validated against an allow-list; illegal jumps throw.
- Only admins may confirm, reject or advance fulfilment states.
- A customer may cancel only while the order is in `awaiting_confirmation` or `confirmed`
  (the cutoff is a setting).
- Refund amount is always taken from the recorded `payments.amount_paise`, never
  recalculated from the cart.
