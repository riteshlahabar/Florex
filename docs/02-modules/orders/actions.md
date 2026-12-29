# Orders - Actions

## `QuoteOrderAction`

A dry run before payment. Re-prices the cart, applies the coupon, adds the delivery charge
for the PIN, and validates the schedule. Returns totals and any blocking error **without**
writing anything.

The checkout page calls this on every change, so the customer never reaches payment with
an order that will be refused.

## `CheckoutTotalsAction`

The website checkout's totals for a cart and a PIN: subtotal, coupon discount, delivery
charge, tax and total, from the same pricing the order uses. The page asks for it once per
saved address, so choosing another address shows that address's charge.

The website coupon box (`CheckoutCouponController`) applies and removes through the cart's
own coupon Actions; there is no second set of coupon rules. `PlaceOrderAction` re-checks it.

## `PlaceOrderAction`

The most important Action in the codebase. It first refuses a payment method that is not
available (`Support\PaymentMethods`), so nothing is held for an order nobody can pay, and a
customer already holding `orders.max_open_per_customer` unsettled orders (`Support\OpenOrderLimit`,
`TOO_MANY_OPEN_ORDERS`). Then,
inside one `DB::transaction()`:

1. **Re-check PIN serviceability** (rule 2) via `Delivery`
2. **Re-check the delivery date and slot** with `Delivery\Data\BookingRules`, the products' own rules included (rule 1)
3. **Lock the slot counter row and verify capacity** (rule 4) via `ReserveSlotAction`
4. **Re-price every line from current variant prices** - never trust the cart snapshot
5. **Re-validate the coupon** and recompute the discount
6. Recompute delivery charge and tax
7. Generate `order_number`
8. Create the order in `pending_payment` with address and product **snapshots**
9. Write the first `order_status_history` row

The Razorpay order is opened by `FinalizeCheckoutAction` after this has committed, because it is a
network call.

Why re-validate what the client already checked: the client result is advisory. Between
the product page and the pay button a PIN can be deactivated, a slot can fill, a price can
change and a coupon can expire.

Throws `PinNotServiceableException`, `DateNotEligibleException`, `SlotUnavailableException`
or `CouponInvalidException` - each mapping to a stable API error code.

An account deleted at the same moment: whichever comes first wins. Either the deletion is refused because of
the new order, or the order is refused with "please sign in" (`OrderRepository::create`).

## `FinalizeCheckoutAction`

Checkout's last step for web and app alike: `PlaceOrderAction`, `Cart\ClearCartAction`, then
`Payments\StartOrderPaymentAction`.
The cart is emptied for **every** placed order (decided 18-12-2026; the API
used to keep it for online orders). A failed online payment is retried against the same order
inside the payment window, nothing empties the cart after a payment is verified, and a kept
cart invites a second order holding the same stock and slot. A refused placement throws
first, so the cart is kept. `CheckoutController` and `Api\OrderController` both call it.

## `ConfirmOrderAction`

**Rule 5.** `awaiting_confirmation` to `confirmed`. Reached from a verified payment
(`MarkOrderPaidAction`, system actor), or by an admin for a paid order still waiting from before
payments confirmed orders. Never for an unpaid order.
Records `confirmed_by` (null for a payment) and `confirmed_at`, writes history, raises
`OrderConfirmed` so `Notifications` can tell the customer and schedule the day-before reminder.

Also the **one place variant stock comes down**: in the same transaction it calls
`Catalog\Actions\DeductVariantStockAction` with a `variantId => quantity` map built from
the order's items, summed so the same variant on two lines is charged for both. Rule 5 is
what puts it here - placing an order spends no stock, and `RejectOrderAction` spends none
either, so only the step that turns a paid request into a sale touches the catalogue. A
refused transition rolls the deduction back with everything else.

## `RejectOrderAction`

**Rule 5.** No longer an admin button (owner, 18-12-2026: saying no is `CancelOrderAction`).
Nothing calls it since COD and its automatic rejection were removed (D22); `rejected` stays
as the status of older orders. In one transaction:
issues a **refund** via `Payments`, **releases the slot**, records reason and actor,
writes history, raises `OrderRejected`.

Rejecting without refunding leaves a paid customer out of pocket - the refund is part of
the same transaction boundary, not a follow-up task.

## `CancelOrderAction`

Customer or admin. A customer's cancellation is checked by `Support\CustomerCancellationRule`
(`awaiting_confirmation` or `confirmed`, not an unpaid online order, before the cutoff
setting) - the same rule behind the API's `is_cancellable` and the website's cancel button.
An admin may cancel until the order leaves the shop (up to `delivery_assigned`) and after
`delivery_failed`, without the cutoff. Refunds, releases the slot, writes
history. The rule is checked again on the locked order row, so a cancellation racing a reschedule
gives back the slot place the order holds now.

## `AdvanceOrderStatusAction`

Admin-only fulfilment moves that need only a click, `OrderStatus::fulfilmentStatuses()`: processing,
quality check, packed, dispatched, completed. The order row is locked first. The allow-list in
[order-lifecycle.md](../../01-architecture/order-lifecycle.md) decides which follow which - illegal
jumps throw.

## Delivery Actions (25-12-2026, not tested)

Each locks the order row first (`OrderRepository::lockFresh`) and changes the status through
`TransitionOrderStatusAction`. Staff names, reasons and remarks never go in the history note, which
the customer reads. Refusals are `DeliveryRefusedException` or `IllegalStatusTransitionException`.

- `AssignDeliveryStaffAction` - give or change the person at packed, delivery assigned or dispatched;
  records from whom to whom. `AssignManyDeliveriesAction` does several, each on its own; an order that
  has moved on is left out and named.
- `RecordDeliveryAction` - the only way to `delivered`. Takes `DeliveryProof` (received by, time,
  remarks); `delivered_at` is the typed time, not in the future and not before the order was placed.
- `RecordFailedDeliveryAction` - reason and remarks. The slot place is kept.
- `RetryDeliveryAction` - same date and slot until that day is over; the slot counter is not touched.
- `RescheduleDeliveryAction` - `ValidateDeliveryScheduleAction`, then `MoveSlotBookingAction`, in one
  transaction. Raises `OrderRescheduled`. Stock and the amount paid, delivery charge included, stay.
- `GetDeliveryAttemptNumberAction` - failed attempts plus one, for `Notifications`.

## `AddOrderNoteAction`

An internal note on an order (`order_notes`), with its author and time. Staff only: no customer page
or API resource loads `Order::internalNotes()`. Notes are added, never edited or deleted.

## `MarkOrderPaidAction` / `MarkPaymentFailedAction`

Called by `Payments\SettlePaymentAction`, `RecordTestPaymentAction` (bypass) and
`RecordPaymentFailureAction`. They raise `OrderPaid` (`late` when the order had already ended) and
`OrderPaymentFailed`, which tell the customer and, for a payment, staff. All order events go out after commit.

A verified payment sets payment `paid` and confirms the order automatically
(`pending_payment` -> `confirmed`, stock deducted, system actor). A failed attempt sets
payment `failed` only; the order stays `pending_payment` for a retry. Neither revives an
expired order: a payment for one that expired, or that an admin cancelled while unpaid, is recorded
as `paid` with a history note for an admin. The refund button exists for the expired one only.

## `PayOrderAction`

Pay now. Owner-scoped, inside the payment window (`Support\PaymentWindow`), refused with
`ORDER_ALREADY_PAID`, `ORDER_EXPIRED`, `ORDER_CANCELLED` or `ORDER_NOT_PAYABLE`. Asks Razorpay first
whether the order was paid after all, then opens or reuses its Razorpay order.

## `MarkOrderRefundedAction`

Called by `Payments` when a refund is processed: `refund_pending` becomes `refunded`.

## `ExpireUnpaidOrdersAction`

Every minute (`florex:orders:expire-unpaid`): `pending_payment` orders older than the
payment window become `expired`; slot place and coupon use are released. Locked and
re-checked per order, so safe against a late payment and repeated runs. Razorpay is asked about each
one first, outside the lock, so an order paid unnoticed is confirmed instead.

## `GetOrderTrackingAction`

Returns the order plus its `order_status_history` timeline, user-scoped.

## `ListCustomerOrdersAction`

Paginated, **user-scoped**, newest first. Optional `OrderListStatus` (active / past, from
`OrderStatus::activeValues()`) and an order-number search (`LikeSearch`), which combine.
Queries live in `CustomerOrderListRepository`, which eager-loads items, slot and status
history.

## `GenerateOrderNumberAction`

`FX` plus sequential, allocated inside the placement transaction so failed attempts leave
no gaps.

## Reads offered to other modules

- `CountNewOrdersAction` - paid orders nobody has started yet (`Order::scopeNewPaid`); the
  dashboard and sidebar badge.
- `SummariseSalesAction` - `{count, total_paise}` of sales placed in a window; the dashboard.
- `CountCustomerOrdersAction` - `{total, in_progress}` for one customer; the account overview.

## Admin order buttons

`Http\Controllers\Admin\OrderActionController` validates through
`Http\Requests\Admin\{CancelOrderRequest, DeclineCancellationRequest, LatePaymentRefundRequest}`.
`OrderNoteController` validates through `StoreOrderNoteRequest`.

## Who made each step

`Support\OrderStepActors` words the actor of every history row for the admin order page (name and
"staff" or "customer", "System", or "Not recorded" on old rows), in two queries at most.
