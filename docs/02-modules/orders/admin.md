# Orders - Admin Screens

## Confirmation queue - the primary screen

**Business rule 5 lives here.** Orders in `awaiting_confirmation`, oldest first, because
every one of them is a customer waiting. Unpaid online orders are left out; COD orders are
not paid yet.

Columns: order number, customer, items, total, delivery date, slot, placed at, time
waiting.

Per order: **Confirm** or **Reject with a reason**. Rejection releases the
slot and stock, and sets a paid order to refund pending.

Bulk confirm is available; bulk reject is not - a rejection takes a reason and a refund,
and should be a deliberate act.

Shown prominently: a count badge in the sidebar, since an unattended queue means unhappy
paying customers.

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
- Actions by state: confirm, reject, advance fulfilment, cancel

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

**Confirmation queue.** Each row has Confirm and Reject buttons; both open a small Bootstrap
popup. Confirm asks "Confirm order FX...? Stock will be deducted and the customer is told the
order is accepted." (Cancel / Confirm). Reject asks for the reason (required, shown to the
customer). Only the popup's button submits.

**All orders.** Columns: order, placed, delivery, recipient, total, status, payment status
(coloured badge, sortable, own filter `filters[payment]`, exported with payment method), Action.
The Action column has an eye icon (order page) and a three-dots menu with the actions the
order's state allows, built by `Orders\Support\OrderAdminMenu`:

| Item | Shown when | Ability | Popup fields |
|---|---|---|---|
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
`admin/orders/modals/queue` and `.../actions`), rendered outside the Livewire table. The
opening button carries `data-order-key` (route key: order number, or id for confirm/reject) and
any values to fill; `public/admin/js/order-actions.js` sets the form action from the popup's
`route(..., '__ORDER__')` template. Each popup posts its `FormState` id plus `_order` / `_number`,
so after a validation error the page reopens that popup for that order with the message inline.
Bootstrap gives the focus trap and Escape; the script focuses the first field and returns focus
to the menu.