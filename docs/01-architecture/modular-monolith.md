# Modular Monolith

One Laravel application, feature-grouped modules, no microservices.

## Layout

```
app/Modules/<Module>/
  Actions/           one use case per class, single public handle()
  Repositories/      all database queries
  Models/            relationships and casts only
  Http/
    Controllers/Web/ Blade controllers - validate and delegate
    Controllers/Api/ API controllers - validate and delegate
    Requests/        FormRequests with field-specific messages
    Resources/       API Resources
  Providers/         exactly one ServiceProvider per module
  Enums/
  Events/
  Listeners/
  database/
    migrations/
    seeders/
    factories/
```

PSR-4 namespaces are registered in `composer.json` as `Florex\<Module>\`.

## Modules

| Module | Responsibility |
|---|---|
| `Admin` | Admin users, the role enum and abilities, admin auth, navigation, the change log |
| `Customers` | Users (email-keyed), sign-in codes, addresses, device tokens |
| `Catalog` | Categories, colours, products, variants, images, reviews |
| `Delivery` | Serviceable PIN codes, slots, capacity, blackout dates |
| `Cart` | Cart and cart items with price snapshots |
| `Orders` | Placement, new-order confirmation, status history |
| `Payments` | Razorpay orders, verification, webhooks, refunds |
| `Offers` | Coupons, redemptions, offer collections |
| `Content` | Settings, pages, FAQs, banners, home sections, menus, media |
| `Notifications` | FCM, email, SMS, templates, in-app centre |

## Boundary rules

- A module may depend on another **through its Actions and Repositories only** - never by
  querying the tables of another module directly.
- Shared domain primitives (money, phone, date formatting) live in `app/Support/`.
- Cross-module reactions use Events, not direct calls, where the reaction is optional
  (for example Orders raises `OrderConfirmed`; Notifications listens).

## Why both Web and Api controllers delegate to the same Action

Business rules live in Actions. If serviceability or slot capacity were checked in a
controller, the web and the Flutter app would drift apart and disagree about what is
deliverable - a bug class that is very hard to trace later.

```
Web  Controller ---\
                     >--- PlaceOrderAction --- Repositories --- DB
Api  Controller ---/
```

## Hard limits

- **Every file under 300 lines.** Split by responsibility, not convenience.
- One class, one responsibility.
- No queries outside Repositories.
- No business logic in controllers, models or Blade.
- No speculative code, fields or tables that no requirement needs.
