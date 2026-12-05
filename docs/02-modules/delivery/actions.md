# Delivery - Actions

## `CheckServiceabilityAction`

**Rule 2.** Input: a PIN code. Output: serviceable yes/no, area name, delivery charge.

- Looks up an **active** `service_pincodes` row
- Returns the area name so the storefront can confirm it back to the customer
- Called from the product detail page, checkout, and again inside `PlaceOrderAction`
- The client result is advisory only. The authoritative check is the one inside the order
  transaction

## `AvailableDatesAction`

**Rule 1.** Output: the list of selectable delivery dates.

- Starts at today plus `delivery.min_lead_days`
- Ends at today plus `delivery.max_advance_days`
- Excludes `delivery_blackout_dates`
- Excludes dates where **every** slot is at capacity
- All date maths in `Asia/Kolkata` - a timezone slip here shifts a customer delivery by a
  day

## `AvailableSlotsAction`

**Rule 4.** Input: a date. Output: each active slot with remaining capacity.

- Reads `slot_bookings` live, never from cache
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

## `ValidateDeliveryScheduleAction`

The combined guard used by `PlaceOrderAction`: re-checks the PIN, the date eligibility and
the slot in one call, so the order path cannot forget one of the three.

## Admin-facing

`CreatePincodeAction`, `UpdatePincodeAction`, `ImportPincodesAction` (CSV / XLSX / XLS),
`CreateSlotAction`, `UpdateSlotAction`, `SetBlackoutDateAction`.

Reducing a slot capacity below its current `booked_count` is allowed but warns - existing
orders are never invalidated.
