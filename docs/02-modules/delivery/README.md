# Delivery Module

Namespace `Florex\Delivery`.

Owns **business rules 1, 2 and 4** - the three constraints that make FLOREX a
pre-booking shop rather than an instant-commerce shop.

## Responsibility

- Serviceable Nashik PIN codes
- Delivery time slots with capacity
- Blackout dates
- Date eligibility: minimum lead time and maximum advance window
- The capacity counter that prevents overbooking
- Delivery staff records (giving them orders is `Orders`)

## Not its responsibility

- Order placement (`Orders` calls into this module)
- Delivery charges collection (set here, charged by `Orders`)

## The three rules this module enforces

| Rule | Enforced by |
|---|---|
| 1 - Advance pre-booking only | `AvailableDatesAction` plus re-validation in `PlaceOrderAction` |
| 2 - PIN-gated delivery | `CheckServiceabilityAction` |
| 4 - Capacity-limited slots | `ReserveSlotAction` with a locked counter row |

## Critical design note

Slot **definitions** are cached. Slot **availability** is never cached, and is read under
a row lock. Caching availability would let two customers both see the last place as free.

## Function docs

| Doc | Contents |
|---|---|
| [schema.md](schema.md) | Tables and models |
| [actions.md](actions.md) | Use cases |
| [api.md](api.md) | Endpoints |
| [admin.md](admin.md) | Admin screens |
