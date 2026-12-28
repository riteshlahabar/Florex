# Delivery - Schema

## `service_pincodes`

| Column | Notes |
|---|---|
| `pincode` | string(6), **unique** |
| `area_name` | shown back to the customer after a successful check |
| `delivery_charge_paise` | integer, may differ per PIN |
| `is_active` | an admin can suspend a PIN without deleting it |

Seeded with the client Nashik PIN list. An empty or inactive list means nothing is
deliverable - that is correct behaviour, not a bug.

## `delivery_slots`

| Column | Notes |
|---|---|
| `label` | "9 AM - 12 PM" - written from the times by `SaveSlotAction` (`Support\SlotTimes`); seeded slots keep the prototype copy until edited |
| `start_time`, `end_time` | time |
| `available_from`, `available_until` | nullable date (IST calendar day), both ends inclusive. Null = open end; both null = every day. Added by `2026_12_18_160000_add_available_dates_to_delivery_slots_table` |
| `capacity` | integer - maximum orders per date for this slot |
| `sort_order` | start time in minutes after midnight, set on save (not typed) |
| `is_active` | |

Seeded from the prototype with three slots. Slots are **admin-defined**, so a fourth slot
needs no code change.

## `delivery_blackout_dates`

`date` (**unique**), `reason`. Dates the admin has closed entirely.

## `delivery_slot_closures`

`date`, `delivery_slot_id` (FK, cascade), **unique together**. One slot closed on one date. Migration
`2026_12_28_100300_create_delivery_slot_closures_table`.

## `slot_bookings`

| Column | Notes |
|---|---|
| `date` | date |
| `delivery_slot_id` | FK |
| `booked_count` | integer |
| | **unique on (`date`, `delivery_slot_id`)** |

This is the **capacity counter**. The row is created on first booking for that date and
slot, then incremented under `lockForUpdate()` inside the order transaction.

Capacity is never derived by counting orders - that races, and two simultaneous checkouts
would both pass the check.

## `delivery_staff`

Migration `2026_12_25_110000_create_delivery_staff_table`. Records only, no login. Staff only: no
customer page or API answer names them.

| Column | Notes |
|---|---|
| `employee_code` | varchar(30), **unique** - the employee ID, and what an import matches on |
| `name` | varchar(120) |
| `phone` | 10 digits (`MobileNumber`) |
| `vehicle_details`, `assigned_area` | varchar(120), nullable |
| `is_available` | on duty now |
| `is_active` | still works here |

Only a person who is active **and** available can be given an order.

## Settings consumed

Read from `settings`, admin-editable:

| Key | Meaning |
|---|---|
| `delivery.min_lead_days` | Earliest selectable date offset from today |
| `delivery.max_advance_days` | Furthest selectable date |
| `delivery.order_cutoff_time`, `delivery.min_notice_hours`, `delivery.day_*` | Cut-off, hours of notice, weekdays (`2026_12_28_100400_add_booking_settings`) |
| `delivery.default_charge_paise` | Fallback when a PIN has no charge |

## Models

`ServicePincode`, `DeliverySlot`, `DeliveryBlackoutDate`, `SlotBooking`, `DeliveryStaff`.

## `india_pincodes`

`pincode` (primary, 6 chars), `district`, `state`. Every Indian PIN code (19,300) with its
district and state, from India Post's *All India Pincode Directory* (data.gov.in, Government
Open Data License - India), reduced to one row per PIN (the district/state most of its post
offices list). Reference data only - it never makes a PIN serviceable by itself. Also fills in
the district and state of an address (`FindPincodePlaceAction`). Loaded by
`IndiaPincodesSeeder` from `Database/Data/india_pincodes.csv`; skipped under the test suite.

## `service_areas`

`type` (`Enums\ServiceAreaType`: `city`, `state`, `country`), `state` (null for country),
`district` (city only; an India Post district), `delivery_charge_paise` (nullable - null
falls back to `delivery.default_charge_paise`), `is_active`.

`CheckServiceabilityAction` resolves a PIN in this order: an active `service_pincodes` row
(its own area name and charge), else the PIN's city, else its state, else a country row - the
place coming from `india_pincodes`. A PIN not in the directory can only be served from the
PIN list. Read live (never cached), like the PIN list, because the order transaction
re-checks it.
