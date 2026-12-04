# Request Lifecycle

Every write request follows the same path. No shortcuts.

```
Route
  -> Middleware        auth, throttle, verified phone
  -> FormRequest       validation, field-specific messages, authorize()
  -> Controller        thin: resolve inputs, call one Action, return response
  -> Action            the use case; owns the business rules; transactional
  -> Repository        all queries
  -> Model             relationships and casts only
  -> Resource / View   serialization or Blade render
```

## Responsibilities

| Layer | Does | Must never |
|---|---|---|
| Controller | Validate via FormRequest, call an Action, shape the response | Contain business logic or queries |
| FormRequest | Rules, per-field messages, authorization | Touch the database beyond existence rules |
| Action | One use case, enforces business rules, wraps writes in a transaction | Know about HTTP, request or session |
| Repository | Every query, including scopes and pagination | Contain business rules |
| Model | Casts, relationships, accessors | Contain queries or business rules |

## Actions

- One public method: `handle()`.
- Constructor-injected dependencies.
- Return domain objects or DTOs, never HTTP responses.
- Wrap multi-table writes in `DB::transaction()`.
- Re-validate business rules even if the controller already did - the Action is the
  boundary that both clients cross.

### An Action never reaches for a guard

**An Action takes an `int $userId`. It never calls `auth()`, `Auth::`, `request()`, or
accepts a `Request`.** The controller resolves who is calling and passes the id down.

This is a hard rule, not a style preference, and the reason is worth knowing because the
first Action that takes a `Request` will look harmless.

Laravel's `$request->user()` resolves the **default** guard. On a route without
`auth:sanctum`, a caller presenting a bearer token therefore comes back as `null` - the
session guard sees nobody. FLOREX has guest-capable routes by design (the cart), so this
is not hypothetical: it shipped. A signed-in customer resolved as a guest, their cart
writes landed in a guest cart, and a stale pre-sign-in cart token sent them to a
different cart entirely. The same root cause in the API rate limiter keyed every
signed-in caller by IP instead of customer id, while the documentation said per-person.

The fix at the HTTP edge is to name the guard - `$request->user('sanctum')` - which works
whether or not the middleware ran.

The point for this layer is the blast radius. Because no Action, Repository, Model, Data
object or `app/Support` class touches a guard, that entire class of bug is **confined to
the HTTP layer and checkable by one grep** rather than by auditing thirty-one
repositories:

```
grep -rn "auth()\|Auth::\|request()\|Request \$" app/Modules/*/{Actions,Repositories,Models,Data} app/Support
```

That must return nothing.

An Action that can ask "who am I?" is an Action that can get a different answer depending
on which route reached it. If one appears to need the caller, pass the id.

Note the failure shape, because it recurs: nobody saw anyone else's data and nothing
errored - the signed-in customer silently *became a different person*. It is
authorisation-shaped without being an authorisation hole, and a test asserting "a guest
gets an empty cart, a signed-in customer gets their own" passes under the session guard
while never exercising the token path.

## Example - placing an order

`PlaceOrderAction` must, inside one transaction:

1. Re-check PIN serviceability (rule 2)
2. Re-check the delivery date against lead time, advance window and blackout dates (rule 1)
3. Lock the `slot_bookings` counter row and verify capacity (rule 4)
4. Re-price the cart from current variant prices, snapshotting each line
5. Re-validate and apply the coupon
6. Create the order in `pending_payment`
7. Increment the slot counter
8. Hand off to Payments for the Razorpay order

The order only reaches `awaiting_confirmation` after payment is verified server-side
(rule 3), and only an admin moves it to `confirmed` (rule 5).
