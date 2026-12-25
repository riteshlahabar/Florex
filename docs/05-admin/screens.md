# Admin Screens

Every screen, grouped by sidebar section. Detail lives in each module `admin.md`.

> **Built today** (the sidebar in `config/admin-nav.php`): Dashboard · Orders
> (all orders, order detail; new orders are decided on the Dashboard) · Catalogue (products, categories,
> colours, reviews) · Customers (customers, messages) · Promotions (coupons, offers) ·
> Delivery (deliveries, delivery staff, calendar, blackout dates, PIN codes, slots) · Content (homepage, menus, pages,
> FAQs, banners, media library, settings). The other screens below are the original plan
> and are **not built**: reports, coupon usage, abandoned carts,
> wishlist report, payments (blocked on Razorpay), notification screens, and System.

## Dashboard

**New orders** card (confirm or cancel each order awaiting a decision; **the number that matters**), orders today, revenue this
period, upcoming deliveries by slot, low-capacity slots, pending reviews, new enquiries.

## Orders

| Screen | Module |
|---|---|
| **New orders** (on the Dashboard) | [orders](../02-modules/orders/admin.md) |
| Orders list | orders - filters: status, payment, delivery from / to, slot, PIN code |
| Order detail | orders - history with who made each change, internal notes |
| Packing slip (print page) | orders |
| Reports | orders |

The Dashboard item carries a **live sidebar badge** of new orders - business rule 5 means
customers are waiting on a decision. (The separate confirmation queue was removed 18-12-2026.)

## Catalogue

| Screen | Module |
|---|---|
| Categories | [catalog](../02-modules/catalog/admin.md) |
| Colours | catalog |
| Products list and form | catalog |
| Reviews moderation | catalog |

## Delivery

| Screen | Module |
|---|---|
| Deliveries - by date, slot and PIN; assign; export only | [delivery](../02-modules/delivery/admin.md) |
| Delivery staff | delivery |
| Serviceable PIN codes | [delivery](../02-modules/delivery/admin.md) |
| Delivery slots | delivery |
| **Delivery calendar** | delivery |
| Delivery settings | delivery |

## Offers

| Screen | Module |
|---|---|
| Coupons | [offers](../02-modules/offers/admin.md) - row Active / Inactive switch, edit, and a guarded delete (refused once any order used the coupon) |
| Coupon usage report | offers |
| Offer collections | [offers](../02-modules/offers/admin.md) - row Active / Inactive switch, edit, and a guarded delete (refused while a menu item, banner or homepage section links to it) |

## Customers

| Screen | Module |
|---|---|
| Customers list and detail | [customers](../02-modules/customers/admin.md) |
| Abandoned carts | [cart](../02-modules/cart/admin.md) |
| Wishlist report | cart |

## Content

| Screen | Module |
|---|---|
| Site settings | [content](../02-modules/content/admin.md) |
| **Homepage builder** | content |
| Banners | content |
| Menus | content |
| Pages | content |
| FAQs | content |
| Media library | content |
| Contact submissions | content |

## Payments

| Screen | Module |
|---|---|
| Payments list and detail | [payments](../02-modules/payments/admin.md) |
| Refunds | payments |
| Reconciliation | payments |

## Notifications

| Screen | Module |
|---|---|
| Templates | [notifications](../02-modules/notifications/admin.md) |
| Notification log | notifications |
| Scheduled notifications | notifications |
| Campaigns | notifications |

## System

Admin users and roles (roles are a fixed enum, see D14 - no `spatie/laravel-permission`), activity log, integration status
showing whether mail, Razorpay, FCM and SMS are configured and in which mode.

## Roles

| Role | Access |
|---|---|
| Super admin | Everything, including settings and admin users |
| Manager | Orders, catalogue, delivery, offers, content |
| Operations | Dashboard new orders, orders, delivery calendar only |
| Content editor | Content and media only |

**After sign-in** (`Admin\Support\AdminHome`) an admin goes to the page they asked for if their role
may open it, otherwise to the first sidebar page it may open: the Dashboard, or Homepage for a
Content editor. `/admin`, the logo and the breadcrumb home icon do the same.

Every route is permission-gated. Missing endpoint authorization is on the security
checklist, and an admin panel is exactly where it tends to be forgotten.
