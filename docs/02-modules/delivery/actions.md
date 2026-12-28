# Delivery - Actions

## `BookingRules` - the one place (28-12-2026)

`Delivery\Data\BookingRules` decides whether a date, or a slot on a date, can be booked. `LoadBookingRulesAction`
loads it for one date or the whole window (two queries). The product page, checkout, `/orders/quote`, placement,
`/delivery/dates`, `/delivery/slots` and the admin reschedule all go through it. **Add a new date or slot rule
here and nowhere else.**

- `dateRefusal()`: notice in days and the cut-off time, booking window, delivery weekdays, blackout dates, then
  every product's own lead time and dates (the message names the product).
- `slotRefusal()`: the slot's date range, a closure of that slot on that date, and the notice in hours before it
  starts.
- Capacity is not here: it is counted under a lock (`ReserveSlotAction`).
- An order after `delivery.order_cutoff_time` counts as placed the next day, for the shop's notice and for a
  product's lead time.
- `DeliveryLimits` carries the products' rules. `Catalog\Actions\GetDeliveryLimitsAction` builds it, so Delivery
  does not depend on Catalog. `ValidateDeliveryScheduleAction` **requires** it. The API asks through the
  `ResolvesDeliveryLimits` contract, which Orders answers.

`CloseSlotAction` / `ReopenSlotAction`: one slot on one date (`delivery_slot_closures`). Orders already in it stay.

## `CheckServiceabilityAction`

**Rule 2.** Input: a PIN code. Output: serviceable yes/no, area name, delivery charge.

- Looks up an **active** `service_pincodes` row
- Returns the area name so the storefront can confirm it back to the customer
- Called from the product detail page, checkout, and again inside `PlaceOrderAction`
- The client result is advisory only. The authoritative check is the one inside the order
  transaction

## `AvailableDatesAction`

**Rule 1.** Output: the list of selectable delivery dates.

- Every date in the window that `BookingRules` allows for the products given
- Excludes dates where **every** slot it allows is at capacity; a date with no slot to book is not offered
- All date maths in `Asia/Kolkata` - a timezone slip here shifts a customer delivery by a
  day

## `AvailableSlotsAction`

**Rule 4.** Input: a date. Output: each active slot with remaining capacity.

- Reads `slot_bookings` live, never from cache
- Lists only the slots `BookingRules` allows on the date; a slot with no range runs every day
- Marks a slot unavailable when `booked_count >= capacity`
- Re-validates that the date itself is still eligible

## `ReserveSlotAction`

**Rule 4, the one that must not race.** Called inside the `PlaceOrderAction` transaction.

1. `lockForUpdate()` on the `slot_bookings` row for that date and slot, creating it if absent
2. Re-read `booked_count` and compare against `capacity`
3. Throw `SlotUnavailableException` if full
4. Increment `booked_count`

Because the row is locked, two simultaneous checkouts serialise and only one gets the last
place.

5. If this booking is the one that crosses the `delivery.near_full_percent` setting,
   dispatch `Delivery\Events\SlotNearCapacity` (after commit) - once, not on every later
   booking. Notifications turns it into the `admin.slot.near_capacity` alert.

## `ReleaseSlotAction`

Decrements the counter. Called on payment failure, rejection and cancellation. Without
this, capacity leaks and slots appear full when they are not.

## `MoveSlotBookingAction`

Rescheduling. Locks both counters, always slot first and then date, takes the new place and gives the
old one back. A full new slot throws and nothing changes. The same date and slot is left alone.

## Delivery staff

`SaveDeliveryStaffAction` (add / edit / toggle), `DeleteDeliveryStaffAction` (refused when any order,
assignment or attempt names the person), `DeliveryStaffImporter`, `ListAssignableStaffAction` and
`GetAssignableStaffAction` (active and available people, for `Orders`).

## `ValidateDeliveryScheduleAction`

The combined guard used by `PlaceOrderAction` and `RescheduleDeliveryAction`: re-checks the PIN, the date eligibility and
the slot in one call, so the order path cannot forget one of the three. A slot whose date
range does not cover the date is refused with `SlotUnavailableException::notOnDate()`
("The 9 AM - 12 PM slot is not available on dd-mm-yyyy. Please choose another slot or date.",
`SLOT_UNAVAILABLE`, field `delivery_slot_id`).

## Admin-facing

`SavePincodeAction` (add / edit / toggle; refuses changing a PIN in use), `DeletePincodeAction`
(refuses a PIN on orders or saved addresses), `PincodeImporter` (CSV / XLSX / XLS),
`SaveSlotAction` (add / edit / toggle; writes the label and `sort_order` from the times),
`DeleteSlotAction` (refused while any order or past delivery attempt uses the slot), `SetBlackoutDateAction`.

Web checkout (`CheckoutController`, `CheckoutForm`) and the API (`DeliveryController`) both
call `AvailableDatesAction` / `AvailableSlotsAction`, and both place orders through
`ValidateDeliveryScheduleAction`, so the slot date range is applied once for both clients.
The admin calendar and dashboard outlook show a slot only on the dates it runs.

Reducing a slot capacity below its current `booked_count` is allowed but warns - existing
orders are never invalidated.
