# Orders - Admin Screens

## New orders - on the dashboard (owner, 18-12-2026)

**Business rule 5 lives here.** There is no separate confirmation queue any more (its menu
item, page `/admin/orders/confirmation-queue`, Livewire table and export were removed; the URL
is a 404). A new order is decided on the dashboard's **New orders** card and appears on
**All orders** from the moment it is placed.

The card (`resources/views/admin/dashboard/new-orders.blade.php`, data from
`Orders\Actions\ListNewOrdersAction` -> `OrderRepository::newestAwaitingAdminDecision`) lists the
orders an admin may decide - `awaiting_confirmation` and COD or already paid online, the same
rule as `ConfirmOrderAction` (`Order::scopeAwaitingAdminDecision`) - newest first, at most 10,
with **View all** linking to All orders filtered `?filters[status]=awaiting_confirmation`.
An unpaid online order is waiting for its payment and is never listed.

Each row: order number (link to the order page), placed (dd-mm-yyyy HH:mm), delivery date and
slot, recipient and phone, items (qty x product (variant)), total and payment method, and two
buttons for admins with `orders.confirm`:

- **Confirm order** - small popup (`admin/orders/modals/confirm`), posts
  `POST /admin/orders/{id}/confirm` (`ConfirmOrderController`, `ConfirmOrderRequest`,
  `ConfirmOrderAction`).
- **Cancel order** - popup with a required reason (`order-cancel-modal` in
  `admin/orders/modals/actions`), posts `POST /admin/orders/{number}/cancel`
  (`CancelOrderAction`: releases stock and slot, paid -> refund pending).

Both redirect back to the dashboard with a success message; the order has left the card. Admins
without `orders.confirm` see the list without buttons (no current role has view without confirm;
the content editor has no dashboard). The greeting says "N new orders are waiting for you to
confirm or cancel" with a **New orders** button to the card, the first stat card links to it,
and the sidebar **Dashboard** item carries the live count badge (`orders.awaiting_confirmation`).

**No admin Reject.** Saying no is cancelling with a reason. `RejectOrderAction` stays only for
the automatic rejection of COD orders not approved within `orders.cod_approval_minutes`
(`RejectUnapprovedCodOrdersAction`, run by `florex:orders:expire-unpaid`); online orders still
expire after `orders.payment_window_minutes`.

## Orders list

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
export.

Columns: order number, customer, total, status, payment status, delivery date, slot,
placed at.
Filters: status, payment status, delivery date range, slot, PIN code, coupon used.

## Order detail

- Customer and **snapshotted** delivery address
- Items with snapshotted names, SKUs, quantities and the prices actually charged
- Totals: subtotal, discount, delivery, tax, total
- Delivery date and slot
- Special instructions
- Payment record with Razorpay ids, and any refund
- **Status timeline** from `order_status_history`, with actor and note
- Actions by state: confirm, advance fulfilment, cancel (reject is automatic only: unapproved COD)

## Delivery day view

Orders grouped by delivery date and slot - the picking and dispatch list. Exports to
CSV / XLSX / XLS for the delivery team.

## Reports

Orders by status, by date, by PIN code, by slot; revenue by period; rejection reasons;
coupon usage. All money formatted from paise.

## Guardrails

- Status jumps are validated against the allow-list - the UI only offers legal transitions
- Rejection requires a reason; it is shown to the customer
- Refund amount comes from the recorded payment, never recalculated from the cart
- Editing a placed order is not supported. Snapshots are history, not working data

## As built - list (05-12-2026)

`OrdersTable` (Livewire, `OrderAdminRepository`): search on order number, recipient phone
or name; status filter (`?filters[status]=confirmed`); sortable; CSV / XLSX / XLS export
with amounts in rupees. **No import** - an imported order would be a sale nobody paid for.

## As built - order actions in popups (18-12-2026)

**New orders card (dashboard).** Confirm order opens a small popup: "Confirm order FX...? Stock
will be deducted and the customer is told the order is accepted." (Not now / Confirm order).
Cancel order asks for the reason (required, shown to the customer). Only the popup's button
submits. (Replaced the confirmation queue's Confirm / Reject, 18-12-2026.)

**All orders.** Columns: order, placed, delivery, recipient, total, status, payment status
(coloured badge, sortable, own filter `filters[payment]`, exported with payment method), Action.
The Action column has an eye icon (order page) and a three-dots menu with the actions the
order's state allows, built by `Orders\Support\OrderAdminMenu`:

| Item | Shown when | Ability | Popup fields |
|---|---|---|---|
| Confirm order | awaiting confirmation, COD or paid online | `orders.confirm` | - (confirm) |
| Mark <next step> | the next fulfilment move is legal | `orders.fulfil` | - (confirm) |
| Cancel this order | status is admin-cancellable and no customer request | `orders.confirm` | reason * |
| Approve cancellation / Decline cancellation | a customer asked to cancel | `orders.confirm` | reason * |
| Cash collected | COD, payment pending, accepted (confirmed..delivered) | `orders.fulfil` | - (confirm) |
| Record cash refund | COD, refund pending | `orders.confirm` | amount *, returned on *, note |
| Refund late payment | expired and paid | `orders.confirm` | reason * |

No item - no dots. The Actions check every rule again.

**Order page.** Summary strip (status, payment status, method, placed, total) with the same
Actions menu top right. Left: items with subtotal / discount (coupon) / delivery / tax / total,
then the status history. Right: customer, delivery address (standard format), delivery slot,
payment (method, status, each payment and refund). Rejected / cancellation requested / late
payment show as alerts.

**How the popups work.** One popup per action per page (`components/admin/modal-form`,
`admin/orders/modals/confirm` and `.../actions`), rendered outside the Livewire table. The
opening button carries `data-order-key` (route key: order number, or id for confirm) and
any values to fill; `public/admin/js/order-actions.js` sets the form action from the popup's
`route(..., '__ORDER__')` template. Each popup posts its `FormState` id plus `_order` / `_number`,
so after a validation error the page reopens that popup for that order with the message inline.
Bootstrap gives the focus trap and Escape; the script focuses the first field and returns focus
to the menu.