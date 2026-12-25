# Payments - Admin Screens

Built 25-12-2026, **not tested**. Orders > Payments, `/admin/payments`.

| What | Ability |
|---|---|
| Payments list, payment page, "Open payment" on the order page | `payments.view` |
| Refund on the payment page | `payments.refund` |
| Refund late payment on the order | `orders.confirm`, as before |

Super admin, Manager and Finance manager hold both payment abilities.

## Payments list

`PaymentsTable`, read by `Repositories\Admin\PaymentAdminRepository`. A row for every payment
started, paid or not. Export only: an imported payment would be money nobody received.

- **Columns:** started, order (with its status), customer, Razorpay payment ID, amount, method, status
  (and an open or failed refund), view icon.
- **Filters:** status, method, refund (to be refunded, pending, failed, refunded), started from / to.
- **Search:** order number, customer name or phone, Razorpay payment or order ID.
- **Export** adds paid on, order status, "Test payment" Yes / No, Razorpay order ID, amount refunded, refund
  status and date.

A bypass payment (D23) has the badge "Test - no money taken" in the list and a warning on its page.

"To be refunded" is money FLOREX still holds for an expired, cancelled or rejected order: a late payment, or
one whose refund failed.

## Payment page

Amount, method, dates, Razorpay IDs, the order and the customer, and every refund with who asked, when,
amount, status, reason and Razorpay refund ID.

**Refund** is offered only when `Orders\Support\PaymentRefundRule` allows it (D26); otherwise the page says
why not. It asks for a reason, which the customer sees in the order history, and always returns all that is
left.

## Deliberately absent

- No marking a payment as paid, and no editing an amount.
- No typed refund amount: there are no partial refunds until the owner sets that policy (scope 12.3).
- No signature and no raw Razorpay answer, on any screen or export: the queries do not read those columns.
- No "send again" for a refund still pending: its job tries 5 times, then `php artisan queue:retry`.
- Keys are only in `.env`; no screen shows them.
