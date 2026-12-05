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

## Delivery slots

List: label, window, capacity, order, active, plus bookings today.

Form: label, start time, end time, capacity, order, active.

Reducing capacity below the current booked count is allowed but warns. Existing orders are
never invalidated.

## Delivery calendar

Month view, the operational heart of the admin.

Each day shows, per slot, booked against capacity, colour-coded as open, nearly full or
full. Blackout dates are marked.

Actions: set or clear a blackout date with a reason, and open a day to see its orders.

## Delivery settings

| Setting | Meaning |
|---|---|
| `delivery.min_lead_days` | Earliest selectable date offset from today - enforces rule 1 |
| `delivery.max_advance_days` | Furthest selectable date |
| `delivery.default_charge_paise` | Fallback when a PIN has no charge |

Changing `min_lead_days` affects only new orders. Existing bookings are untouched.

## Guardrails

- Deactivating the last active PIN code warns that nothing will be deliverable
- Deactivating a slot with future bookings warns and lists the affected orders
- Setting a blackout date that already has bookings warns and lists them - it does not
  silently cancel anything

## As built - lists (05-12-2026)

PIN codes and slots are Livewire tables (`PincodesTable`, `SlotsTable`) with search,
sorting, a status filter, export and import. Each row keeps its inline edit form.

- PIN import matches on the PIN; headings `PIN code, Area, Delivery charge (INR), Status`.
  An empty charge means "use the default from settings", as on the form.
- Slot import matches on the label; headings `Label, Starts, Ends, Capacity, Order, Status`,
  times as HH:MM.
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
