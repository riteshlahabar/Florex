# Delivery - Admin Screens

This is the control panel for the three constraints that define the business. Everything
here is admin-managed - no PIN code, slot or date rule is hardcoded.

## Serviceable PIN codes

Livewire table: highlighted header, server-side pagination, sortable, CSV / XLSX / XLS
import and export.

Columns: PIN, area name, delivery charge, active, orders delivered.
Filters: active, charge range.
Bulk: activate, deactivate.

**Import is the important one** - the client will supply the Nashik PIN list as a
spreadsheet rather than typing it in. Import validates each row and reports per-row
errors.

### As built - row actions (18-12-2026)

- Add form: PIN code, area name, delivery charge. No active switch - a new PIN code is
  active (`SavePincodeAction` sets `is_active = true` when creating; `PincodeRequest` no
  longer accepts `is_active`). The importer's Status column still sets it.
- Columns: PIN (links to edit), area, delivery charge, Status (the `x-admin.row-toggle`
  Active / Inactive switch), actions (`x-admin.row-edit`, `x-admin.row-delete`), as on
  Coupons and Offers. Filter: Active / Inactive.
- Edit page `GET /admin/delivery/pincodes/{id}/edit` -> `PATCH` (two columns, red asterisks,
  per-field messages). Changing the PIN itself is refused with a field message while any
  order or saved address uses the old PIN; area and charge can always be edited.
- `DELETE /admin/delivery/pincodes/{id}` -> `DeletePincodeAction`: refused with "This PIN
  code is in use on orders or saved addresses - switch it off instead." when
  `PincodeAdminRepository::isInUse()` finds the PIN on `orders.pincode` or
  `addresses.pincode` (both store the PIN by value); otherwise deleted and the cached
  active list cleared.
- All routes `whereNumber('pincode')` under `admin.can:delivery.manage`.

## Delivery slots

### As built - dates, row actions (18-12-2026)

- Add form (`slots.blade.php`) and edit page (`GET /admin/delivery/slots/{id}/edit` ->
  `PATCH`, `slot-edit.blade.php`) share `partials/slot-fields.blade.php`, two columns:
  - **Dates**: From / To, each a dd-mm-yyyy text field with a calendar button
    (`x-admin.date-input`: the browser's own date picker writes the day back as
    dd-mm-yyyy; no package). Both optional - empty means every day. To must be on or
    after From; From cannot be in the past when adding.
  - **Time**: From / To (`start_time` / `end_time`, To after From) and **Capacity**
    (red asterisks, per-field messages, scroll to the first error).
- No Label, Order shown or active switch on the form. `SaveSlotAction` writes the label
  from the times ("9 AM - 12 PM", "9:30 AM - 1 PM" - `Support\SlotTimes`) and
  `sort_order` as the start time in minutes, so slots list by start time. A new slot is
  active.
- Columns: Label (links to edit), Dates ("Every day" when none), Time, Capacity, Status
  (the `x-admin.row-toggle` Active / Inactive switch), actions (`x-admin.row-edit`,
  `x-admin.row-delete`), as on Coupons and Offers. The old inline capacity form and
  Close / Reopen button are gone. Filter: Active / Inactive.
- `DELETE /admin/delivery/slots/{id}` -> `DeleteSlotAction`: refused with "This slot is
  used by orders - switch it off instead." when any order names the slot; otherwise
  deleted (its booking counters cascade) and the cached slot list cleared.
- Import / export headings: `Label, Available from, Available until, Starts, Ends,
  Capacity, Status`. Dates dd-mm-yyyy and optional; Label is exported for reading and
  ignored on import. Rows match on start, end, from and until, so the same times on two
  ranges are two slots.
- All routes `whereNumber('slot')` under `admin.can:delivery.manage`.

Reducing capacity below the current booked count is allowed. Existing orders are never
invalidated.

## Delivery calendar

Month view, the operational heart of the admin.

Each day shows, per slot, booked against capacity, colour-coded as open, nearly full or
full. Blackout dates are marked.

Actions: set or clear a blackout date with a reason, and open a day to see its orders. **Close slot / Open slot**
under each slot closes that slot for that date only (28-12-2026); it says how many orders are already in it. A
weekday switched off in the settings reads "Not a delivery day".

## Delivery settings

| Setting | Meaning |
|---|---|
| `delivery.min_lead_days` | Earliest selectable date offset from today - enforces rule 1 |
| `delivery.max_advance_days` | Furthest selectable date |
| `delivery.order_cutoff_time` | HH:MM. An order after it counts as placed the next day. Empty = no cut-off |
| `delivery.min_notice_hours` | Hours needed before a slot starts, on top of the days. 0 = none |
| `delivery.day_monday` ... `delivery.day_sunday` | Whether FLOREX delivers on that weekday |
| `delivery.default_charge_paise` | Fallback when a PIN has no charge |

Changing `min_lead_days` affects only new orders. Existing bookings are untouched.

## Guardrails

- Deactivating the last active PIN code warns that nothing will be deliverable
- Deactivating a slot with future bookings warns and lists the affected orders
- Setting a blackout date that already has bookings warns and lists them - it does not
  silently cancel anything

## As built - lists (05-12-2026)

PIN codes and slots are Livewire tables (`PincodesTable`, `SlotsTable`) with search,
sorting, a status filter, export and import. Both use row actions (see above).

- PIN import matches on the PIN; headings `PIN code, Area, Delivery charge (INR), Status`.
  An empty charge means "use the default from settings", as on the form.
- Slot import: see Delivery slots above.
- Both validate every row first and save nothing if any row fails.

## As built - calendar and blackouts (05-12-2026)

- `GET /admin/delivery/calendar?month=yyyy-mm` (`DeliveryCalendarController`,
  `BuildDeliveryMonthAction`): a Monday-first month grid. Each day lists every active
  slot as booked / capacity, coloured open, nearly full (at least
  `delivery.near_full_percent`, default 80, a new seeded setting), full, or capacity 0.
  Three queries per month. Each day links to the orders list filtered to that delivery
  date (`filters[delivery]=yyyy-mm-dd`) and has a one-click "Black out" button.
- `SlotAvailability::level()` / `isNearlyFull()` hold the threshold maths, shared with
  the near-capacity alert.
- `GET /admin/delivery/blackouts`: add form (dd-mm-yyyy + reason), `BlackoutDatesTable`
  (upcoming / past filter, export) and import (`Date, Reason`, matched on date).
  `SaveBlackoutDateAction` returns how many orders are already booked on the date and
  the flash message says so - booked orders are never cancelled automatically.
  A blackout can be deleted, which reopens the date.

## As built - delivery staff and deliveries (25-12-2026, not tested)

**Delivery staff** (`/admin/delivery/staff`, `delivery.manage`): add form, edit page, list with search,
sorting, status and available filters, Active / Inactive switch, edit and delete icons, CSV / XLSX / XLS
import and export. Headings `Employee ID, Name, Mobile, Vehicle details, Assigned area, Available,
Status`, matched on the employee ID. Delete is refused with "This person is on one or more orders -
switch them off instead." Switching off stops new orders only; orders already with them stay.

**Deliveries** (`/admin/delivery/deliveries`, `delivery.manage`): accepted orders not delivered yet,
overdue days included, by date, slot and PIN code with a heading for each group. Filters: delivery from /
to, slot, PIN code, status (Delivered too), delivery person or Not assigned. Tick orders and assign them
to one person (`orders.fulfil`); the three-dots menu is the one on All orders. Sorting by a column
drops the headings. Export only: an imported row would be an order nobody paid for.
