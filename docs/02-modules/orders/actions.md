# Orders - Actions

## `QuoteOrderAction`

A dry run before payment. Re-prices the cart, applies the coupon, adds the delivery charge
for the PIN, and validates the schedule. Returns totals and any blocking error **without**
writing anything.

The checkout page calls this on every change, so the customer never reaches payment with
an order that will be refused.

## `PlaceOrderAction`

The most important Action in the codebase. Everything inside one `DB::transaction()`:

1. **Re-check PIN serviceability** (rule 2) via `Delivery`
2. **Re-check the delivery date** against lead time, advance window and blackout dates (rule 1)
3. **Lock the slot counter row and verify capacity** (rule 4) via `ReserveSlotAction`
4. **Re-price every line from current variant prices** - never trust the cart snapshot
5. **Re-validate the coupon** and recompute the discount
6. Recompute delivery charge and tax
7. Generate `order_number`
8. Create the order in `pending_payment` with address and product **snapshots**
9. Write the first `order_status_history` row
10. Hand off to `Payments` to create the Razorpay order

Why re-validate what the client already checked: the client result is advisory. Between
the product page and the pay button a PIN can be deactivated, a slot can fill, a price can
change and a coupon can expire.

Throws `PinNotServiceableException`, `DateNotEligibleException`, `SlotUnavailableException`
or `CouponInvalidException` - each mapping to a stable API error code.

## `ConfirmOrderAction`

**Rule 5.** Admin-only. `awaiting_confirmation` to `confirmed`.
Records `confirmed_by` and `confirmed_at`, writes history, raises `OrderConfirmed` so
`Notifications` can tell the customer and schedule the day-before reminder.

Also the **one place variant stock comes down**: in the same transaction it calls
`Catalog\Actions\DeductVariantStockAction` with a `variantId => quantity` map built from
the order's items, summed so the same variant on two lines is charged for both. Rule 5 is
what puts it here - placing an order spends no stock, and `RejectOrderAction` spends none
either, so only the step that turns a paid request into a sale touches the catalogue. A
refused transition rolls the deduction back with everything else.

## `RejectOrderAction`

**Rule 5.** Admin-only. Requires a reason. In one transaction:
issues a **refund** via `Payments`, **releases the slot**, records reason and actor,
writes history, raises `OrderRejected`.

Rejecting without refunding leaves a paid customer out of pocket - the refund is part of
the same transaction boundary, not a follow-up task.

## `CancelOrderAction`

Customer or admin. Allowed only while `awaiting_confirmation` or `confirmed`, and before a
cutoff setting. Refunds, releases the slot, writes history.

## `AdvanceOrderStatusAction`

Admin-only fulfilment moves: `confirmed` to `processing` to `packed` to `dispatched` to
`delivered`. Validates against an allow-list - illegal jumps throw.

## `MarkOrderPaidAction` / `MarkPaymentFailedAction`

A verified payment sets payment `paid` and confirms the order automatically
(`pending_payment` -> `confirmed`, stock deducted, system actor). A failed attempt sets
payment `failed` only; the order stays `pending_payment` for a retry. Neither revives an
expired order.

## `ExpireUnpaidOrdersAction`

Every minute (`florex:orders:expire-unpaid`): `pending_payment` orders older than the
payment window become `expired`; slot place and coupon use are released. Locked and
re-checked per order, so safe against a late payment and repeated runs.

## `GetOrderTrackingAction`

Returns the order plus its `order_status_history` timeline, user-scoped.

## `ListCustomerOrdersAction`

Paginated, **user-scoped**, newest first.

## `GenerateOrderNumberAction`

`FX` plus sequential, allocated inside the placement transaction so failed attempts leave
no gaps.
