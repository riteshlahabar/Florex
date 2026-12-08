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

- Creating a customer manually - identity comes only from a verified email address
- Viewing or resetting a password - there are none
- Editing the email address - that is the identity, and changing it would need a code sent to the new address

## Export

Customers list exports in CSV, XLSX and XLS per the global standard. Addresses and
phone numbers are included; the export is permission-gated.

## As built (05-12-2026)

- Routes in `routes/admin/customers.php`. Reading needs `customers.view`; disabling an
  account needs the new `customers.manage` ability (Super admin, Manager).
- `CustomersTable` (Livewire): name, email, phone, orders, last order, joined, status.
  Search on name/email/phone; status filter. Export only - no import, because an
  account loaded from a sheet would be an identity nobody verified.
- Detail shows the latest 20 orders and the saved addresses.
- `SetCustomerActiveAction` disables or re-enables. Disabling also deletes every
  Sanctum token, so the customer is signed out at their next request.
- Not yet: total spent, date-range / has-orders filters, reviews and devices on the
  detail page.
