# Customers - Admin Screens

## Customers list

Livewire table: highlighted header, server-side pagination, sortable columns, CSV / XLSX /
XLS export.

Columns: name, email, phone, orders count, total spent (paise formatted to INR),
registered on (`dd-mm-yyyy`), status.

Filters: active/inactive, registered date range, has orders.

## Customer detail

- Profile and contact
- Saved addresses
- Order history with status
- Reviews submitted
- Device/platform list
- Action: enable or disable the account (disabling blocks login at
  `FindOrCreateUserAction`)

## Not available in admin

- Creating a customer manually - identity comes only from a verified mobile number
- Viewing or resetting a password - there are none
- Editing the mobile number - that is the identity, and changing it would need a code sent to the new number

## Export

Customers list exports in CSV, XLSX and XLS per the global standard. Addresses and
phone numbers are included; the export is permission-gated.

## As built (05-12-2026)

- Routes in `routes/admin/customers.php`. Reading needs `customers.view` (Super admin, Manager,
  Customer support); approving or disabling an account needs `customers.manage` (Super admin, Manager);
  moving a contact message along needs `enquiries.manage` (those two and Customer support).
- `CustomersTable` (Livewire): name, email, phone, orders, last order, joined, status.
  Search on name/email/phone; status filter. Export only - no import, because an
  account loaded from a sheet would be an identity nobody verified.
- Detail shows the latest 20 orders and the saved addresses.
- `SetCustomerActiveAction` disables or re-enables. Disabling also deletes every
  Sanctum token, so the customer is signed out at their next request. This and every approval change
  go in the change log, as "Customer 12" with no personal details.
- Not yet: total spent, date-range / has-orders filters, reviews and devices on the
  detail page.

## Approval (24-12-2026)

The list has an Approval column and filter. The customer page has an **Approval** card: a message box,
the buttons the current status allows, and the history. `POST admin/customers/{customer}/approval`,
ability `customers.manage`. A message is required when asking for information.

## Deleted accounts (28-12-2026)

An account its customer deleted stays in the list as "Deleted customer", status **Deleted**, with its orders.
It has no approval or enable buttons. The change log says "Deleted by the customer". Staff cannot delete one.
