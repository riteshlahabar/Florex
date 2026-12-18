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
