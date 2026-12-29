# Admin Table Standard

Every list screen in the admin follows this, per the global standard. It is not optional
and not per-screen discretion.

## Required on every list screen

| Requirement | Implementation |
|---|---|
| Highlighted header row | Cuba table header class, applied by the base component |
| **Server-side pagination** | Livewire `WithPagination`, never a client-side slice |
| **Sortable columns** | Click to sort, validated against a column allow-list |
| **Import** | CSV, XLSX, XLS |
| **Export** | CSV, XLSX, XLS |

Import is required where data arrives in bulk from the client - PIN codes, products,
coupons. Export is required everywhere.

**Export-only lists:** orders, payments, stock and its history, reviews, product questions, reported content,
customers, contact messages, campaigns, admin users and the change log. Reports, the change log and the stock history are read-only,
so they are also the lists with no Action column. Stock is changed with a reason, on its own page. Importing
them would forge sales, reviews, identities or customers' words ([D15](../00-overview/decisions.md)).

## Why Livewire and not DataTables

Cuba ships `yajra/laravel-datatables ^12`, which targets Laravel 12 and will not install
cleanly on Laravel 13.45. Livewire tables also keep queries inside Repositories, which the
global standard requires. See [D2](../00-overview/decisions.md).

## Base component

`App\Support\Admin\DataTable` - an abstract Livewire component providing search, filters,
sorting, pagination, bulk actions, and the import and export hooks.

Each screen subclasses it and declares columns, filters and the Repository method to call.
Shared behaviour sits in one place, which keeps each table file well under 300 lines.

## Filters

`filterOptions()` declares them: a dropdown by default (`options`), or a typed one with
`'type' => 'date'` (dd-mm-yyyy, with a calendar button) or `'type' => 'pincode'`. The screen's
Repository ignores a value it cannot read. More than five filters wrap onto further rows.

## Sorting safety

Sort column and direction are validated against an allow-list before reaching the query.
Interpolating a sort parameter into SQL is an injection route, and it is on the security
checklist.

## Pagination

Server-side always. The bottom bar holds "Per page", "Showing X to Y of Z" and the page links. `per_page` is capped. A product list with thousands of rows must never
load unpaginated - that is how an admin panel becomes unusable after launch.

## Export rules

- Export respects the **current filters**, so what is exported is what is on screen
- Money is formatted from paise to INR in the export
- Dates export as `dd-mm-yyyy`
- Exports run on a **queue** when the row count is large, and are delivered as a download
  notification rather than a blocking request
- Exports containing customer phone numbers are permission-gated

## Import rules

- Validate **every row** before writing anything
- A failed batch writes **nothing** - no partial imports
- Report per-row errors with row numbers and the offending column
- Downloadable template per importable entity
- Money columns accept rupees and convert to paise once, during import

## Empty states

Every table has a real empty state saying what the screen is for and offering the create
action - not a bare *No records found*.
