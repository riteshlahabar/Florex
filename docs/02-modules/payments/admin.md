# Payments - Admin Screens

**None of these screens is built.** Today the admin sees payments only in the order page's payment
box: verified payments and their refunds, a bypass one as "Test payment - no money taken".

## Payments list

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
export.

Columns: order number, customer, amount, method, status, verified at, Razorpay payment id.
Filters: status, method, date range, amount range, verified or not.

The **unverified** filter is the one that matters operationally - a row with
`verified_at` null and a Razorpay payment id present means the customer may have been
charged without the order progressing.

## Payment detail

- Order link and customer
- Amount, method, gateway ids
- Verification timestamp and the signature that was verified
- Raw gateway payload, collapsed, for reconciliation
- Linked refunds
- Webhook events received for this payment

## Refunds list

Columns: order number, amount, reason, status, created, processed at.
Filters: status, date range.

Refunds are **created by order rejection or cancellation**, never started from this
screen. The screen is for tracking, not initiating.

## Reconciliation

Scheduled `ReconcilePaymentsAction` surfaces payments stuck in `created` past the timeout,
listed here with a re-query action.

## Settings

Razorpay key id, key secret and webhook secret live in `.env`, **not** in settings and
**not** in the database. The admin screen shows only whether they are configured and which
mode (test or live) is active.

## Deliberately absent

- No manual payment marking. A payment is paid only when server-side verification says so
- No editing amounts. The recorded amount is what the gateway processed
