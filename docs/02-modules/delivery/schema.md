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
| `label` | 9:00 AM to 12:00 PM |
| `start_time`, `end_time` | time |
| `capacity` | integer - maximum orders per date for this slot |
| `sort_order`, `is_active` | |

Seeded from the prototype with three slots. Slots are **admin-defined**, so a fourth slot
needs no code change.

## `delivery_blackout_dates`

`date` (**unique**), `reason`. Dates the admin has closed entirely.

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

## Settings consumed

Read from `settings`, admin-editable:

| Key | Meaning |
|---|---|
| `delivery.min_lead_days` | Earliest selectable date offset from today |
| `delivery.max_advance_days` | Furthest selectable date |
| `delivery.default_charge_paise` | Fallback when a PIN has no charge |

## Models

`ServicePincode`, `DeliverySlot`, `DeliveryBlackoutDate`, `SlotBooking`.
