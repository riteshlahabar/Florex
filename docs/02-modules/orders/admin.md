# Orders - Admin Screens

## New orders - on the dashboard (owner, 18-12-2026)

**Business rule 5 lives here.** There is no separate confirmation queue any more (its menu
item, page `/admin/orders/confirmation-queue`, Livewire table and export were removed; the URL
is a 404). A new paid order is started or cancelled on the dashboard's **New orders** card; every
order appears on **All orders** from the moment it is placed.

The card (`resources/views/admin/dashboard/new-orders.blade.php`, data from
`Orders\Actions\ListNewOrdersAction` -> `OrderRepository::newestNewPaid`) lists the paid orders
nobody has started (`Order::scopeNewPaid`: payment `paid`, status `confirmed`, or
`awaiting_confirmation` for one paid before payments confirmed orders) - newest first, at most 10,
with **View all** linking to All orders filtered `?filters[status]=confirmed`.
An unpaid order is waiting for its payment and is never listed. (Changed 24-12-2026 with D22: a
verified payment confirms the order, so a card of orders "to confirm" would always be empty.)

Each row: order number (link to the order page), placed (dd-mm-yyyy HH:mm), delivery date and
slot, recipient and phone, items (qty x product (variant)), total and payment method, and two
buttons:

- **Mark Processing** (`orders.fulfil`) - opens the shared `order-advance-modal`; the order is
  started and leaves the card. Label from `OrderStatusLabel`.
- **Confirm order** (`orders.confirm`) - only on a paid order still `awaiting_confirmation`, instead
  of Mark Processing: small popup (`admin/orders/modals/confirm`), posts
  `POST /admin/orders/{id}/confirm` (`ConfirmOrderController`, `ConfirmOrderRequest`,
  `ConfirmOrderAction`).
- **Cancel order** (`orders.confirm`) - popup with a required reason (`order-cancel-modal` in
  `admin/orders/modals/actions`), posts `POST /admin/orders/{number}/cancel`
  (`CancelOrderAction`: releases stock and slot, paid -> refund pending).

All redirect back to the dashboard with a success message. Admins without the abilities see the
list without buttons (the content editor has no dashboard). The greeting says "N new paid orders
are waiting for you to start" with a **New orders** button to the card, the first stat card links
to it, and the sidebar **Dashboard** item carries the live count badge (`orders.new`).

**No admin Reject.** Saying no is cancelling with a reason. Unpaid orders expire after
`orders.payment_window_minutes` (`florex:orders:expire-unpaid`).

**Old COD orders (D22).** They stay on All orders and still open, labelled "Cash on delivery". One
still open can be moved through fulfilment or cancelled; it can no longer be confirmed, marked
collected or have a cash refund recorded.

## Orders list

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
export.

Columns: order number, customer, total, status, payment status, delivery date, slot,
placed at.
Filters: status, payment status, delivery date from / to, delivery slot, PIN code.

## Order detail

- Customer and **snapshotted** delivery address
- Items with snapshotted names, SKUs, quantities and the prices actually charged
- Totals: subtotal, discount, delivery, tax, total
- Delivery date and slot
- Special instructions
- Payment record with Razorpay ids, and any refund
- **Status timeline** from `order_status_history`, with who made each change and the note
- **Internal notes** (staff only) and a **Packing slip** button
- Actions by state: confirm, advance fulfilment, cancel

## Delivery day view

Built as Delivery > Deliveries (25-12-2026), see the end of this page.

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

## As built - order work (25-12-2026, not tested)

- **Filters:** delivery date from and to (typed dd-mm-yyyy or picked), delivery slot (switched-off
  slots too) and PIN code (6 digits), in the URL as `filters[delivery_from]`, `[delivery_to]`,
  `[slot]`, `[pincode]`. They replace the single delivery date dropdown; the delivery calendar's
  Orders link fills both dates. Anything half-typed is ignored. The export follows them.
- **Statuses:** quality check, delivery assigned, delivery failed and completed are in the status
  filter and the three-dots menu. Processing and packed offer two next steps, since quality check and
  delivery assigned may be skipped.
- **Order page:** status history has a **By** column; **Internal notes** card (`POST
  /admin/orders/{number}/notes`, `orders.fulfil`; reading needs `orders.view`); **Packing slip** button.
- **Packing slip** (`GET /admin/orders/{number}/packing-slip`, `orders.view`): a print page with the
  address, delivery date and slot, items with SKU and quantity, and the customer's instructions. No
  prices, payment details or internal notes, because it goes with the parcel.

## As built - order actions in popups (18-12-2026)

**New orders card (dashboard).** Mark Processing opens the same popup as the All orders menu.
Confirm order opens a small popup: "Confirm order FX...? Stock
will be deducted and the customer is told the order is accepted." (Not now / Confirm order).
Cancel order asks for the reason (required, shown to the customer). Only the popup's button
submits. (Replaced the confirmation queue's Confirm / Reject, 18-12-2026.)

**All orders.** Columns: order, placed, delivery, recipient, total, status, payment status
(coloured badge, sortable, own filter `filters[payment]`, exported with payment method), Action.
The Action column has an eye icon (order page) and a three-dots menu with the actions the
order's state allows, built by `Orders\Support\OrderAdminMenu`:

| Item | Shown when | Ability | Popup fields |
|---|---|---|---|
| Confirm order | awaiting confirmation and paid | `orders.confirm` | - (confirm) |
| Mark <next step> (one item per legal step) | the next fulfilment move is legal | `orders.fulfil` | - (confirm) |
| Cancel this order | status is admin-cancellable and no customer request | `orders.confirm` | reason * |
| Approve cancellation / Decline cancellation | a customer asked to cancel | `orders.confirm` | reason * |
| Refund late payment | expired or cancelled, and paid (`LatePayment`) | `orders.confirm` | reason * |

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

## As built - delivery staff, proof and failed deliveries (25-12-2026, not tested)

New items in the three-dots menu, on All orders and Deliveries. All need `orders.fulfil`:

| Item | Shown when | Popup fields |
|---|---|---|
| Assign / Change delivery person | packed, delivery assigned, dispatched | person * |
| Mark Delivered | dispatched | received by *, delivered at * (now), remarks |
| Delivery failed | dispatched | reason *, remarks |
| Try delivery again | delivery failed, day not over | - (confirm) |
| Reschedule delivery | delivery failed | new date *, slot * |

Marking an order delivered always goes through the proof popup; `/advance` refuses it.

**Order page:** a **Delivery person** card with an Assign / Change button (no actions menu, owner's
choice), **Delivery attempts** (proof or failure of each) and **Delivery person changes**.

The Deliveries screen and staff records are in [delivery/admin.md](../delivery/admin.md).
