# Admin Screens

Every screen, grouped by sidebar section. Detail lives in each module `admin.md`.

> **Built today** (the sidebar in `config/admin-nav.php`): Dashboard · Orders
> (all orders, order detail, payments; new orders are decided on the Dashboard) · Catalogue (products, stock, categories,
> colours, reviews, questions, reported content) · Customers (customers, messages) · Promotions (coupons, offers, campaigns) ·
> Delivery (deliveries, delivery staff, calendar, blackout dates, PIN codes, slots) · Content (homepage, menus, pages,
> FAQs, banners, media library, settings) · System (admin users, change log) · Reports (eight, below). The other screens below are the original plan
> and are **not built**: abandoned carts,
> wishlist report, notification screens, and the rest of System.

## Dashboard

**New orders** card (confirm or cancel each order awaiting a decision; **the number that matters**), paid orders today,
sales and average order over 30 days, total orders, orders awaiting packing and awaiting delivery by status, customers to
approve, low and out of stock, payments to refund, refunds pending, upcoming deliveries by slot, reviews and messages
waiting. Each figure links to the list it was counted from. Sales money needs `sales.view`; test orders are shown apart.

## Orders

| Screen | Module |
|---|---|
| **New orders** (on the Dashboard) | [orders](../02-modules/orders/admin.md) |
| Orders list | orders - filters: status, payment, delivery from / to, slot, PIN code |
| Order detail | orders - history with who made each change, internal notes |
| Packing slip (print page) | orders |

The Dashboard item carries a **live sidebar badge** of new orders - business rule 5 means
customers are waiting on a decision. (The separate confirmation queue was removed 18-12-2026.)

## Catalogue

| Screen | Module |
|---|---|
| Categories | [catalog](../02-modules/catalog/admin.md) |
| Colours | catalog |
| Products list and form; duplicate, archive, restore | catalog |
| Stock - levels, changes with a reason, history; export only | catalog |
| Reviews moderation | catalog |
| Questions (`/admin/questions`) - answer, publish, turn down; badge of waiting ones | [catalog](../02-modules/catalog/admin.md) |
| Reported content (`/admin/reported`) - take down or keep; badge of open reports | catalog |

## Delivery

| Screen | Module |
|---|---|
| Deliveries - by date, slot and PIN; assign; export only | [delivery](../02-modules/delivery/admin.md) |
| Delivery staff | delivery |
| Serviceable PIN codes | [delivery](../02-modules/delivery/admin.md) |
| Delivery slots | delivery |
| **Delivery calendar** - close a day, or one slot on one date | delivery |
| Delivery settings | delivery |

## Offers

| Screen | Module |
|---|---|
| Coupons | [offers](../02-modules/offers/admin.md) - row Active / Inactive switch, edit, and a guarded delete (refused once any order used the coupon) |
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
| Payments list and detail, with refunds; export only | [payments](../02-modules/payments/admin.md) |

In the sidebar it is under Orders.

## Notifications

| Screen | Module |
|---|---|
| Templates | [notifications](../02-modules/notifications/admin.md) |
| Notification log | notifications |
| Scheduled notifications | notifications |
| Campaigns - in the sidebar under Promotions, `offers.manage`; export only | notifications |

## Reports

`/admin/reports/...`, read and export only (CSV, XLSX, XLS). Every report has From and To, opens on the last 30 days, says
what it counts, and shows totals over all rows. What a sale is: [D-15a](../00-overview/decisions.md).

| Report | Shows | Ability |
|---|---|---|
| Sales | by day, week, month or year: orders, items, discount, delivery, tax, total, average, given back | `sales.view` |
| Orders | by status, order day, order month or delivery day: delivered, cancelled, failed deliveries, repeat orders | `orders.view` |
| Customers | who bought, how often, repeat customers; or new customers and their approval | `customers.view` |
| Products | by product or category: quantity, orders, value | `catalog.manage` |
| Inventory | opening, received, sold, damaged, written off, adjusted, closing; stock level filter | `stock.manage` |
| Payments | by day, month or method: received, failed, not paid, refunded, kept | `sales.view` | x | x | | | | | x | |
| `payments.view` |
| Coupons | orders, customers, discount given, sales with it | `offers.manage` |
| Delivery | by day and slot (how full) or by delivery person: delivered, late, failed | `delivery.manage` |

Money in Customers and Products shows only with `sales.view`. Code: `App\Support\Admin\Reports` and one source and one
table class in each module.

## System

**Admin users** (`/admin/system/users`, `admins.manage`; built 25-12-2026, not tested): add form (name,
email, role, password twice), edit page, list with search, sorting, role and status filters, Active /
Inactive switch, edit and delete icons. Export only. An empty password on the edit page keeps the saved
one. Who may change whom: [D24](../00-overview/decisions.md).

**Change log** (`/admin/system/changes`, `audit.view`; built 25-12-2026, not tested): when, by, type,
record, field, old value, new value. Search, filters (type, staff member, from / to date), sorting, export.
Nothing on it can be edited, deleted or imported. What it holds: [D25](../00-overview/decisions.md).

Not built: integration status showing whether mail, Razorpay, FCM and SMS are configured and in which mode.

## Roles

| Role | Access |
|---|---|
| Super admin | Everything, including settings and admin users |
| Manager | Orders, catalogue, delivery, offers, content, customers |
| Operations | Dashboard new orders, orders, stock, delivery |
| Content editor | Content and media only |
| Catalogue manager | Categories, products, images, stock and prices |
| Customer support | Reads orders and customers; handles messages; answers product questions |
| Finance manager | Reads orders; sees sales and payments, and refunds them |
| Delivery manager | Reads orders, moves them on, all of Delivery |

| Ability | Super | Manager | Operations | Content | Catalogue | Support | Finance | Delivery |
|---|---|---|---|---|---|---|---|---|
| `orders.view` | x | x | x | | | x | x | x |
| `orders.confirm` | x | x | x | | | | | |
| `orders.fulfil` | x | x | x | | | | | x |
| `payments.view` | x | x | | | | | x | |
| `payments.refund` | x | x | | | | | x | |
| `catalog.manage` | x | x | | | x | | | |
| `stock.manage` | x | x | x | | x | | | |
| `catalog.reviews` (reviews and reported content) | x | x | | | | | | |
| `catalog.questions` | x | x | | | | x | | |
| `delivery.manage` | x | x | x | | | | | x |
| `offers.manage` | x | x | | | | | | |
| `content.manage` | x | x | | x | | | | |
| `customers.view` | x | x | | | | x | | |
| `customers.manage` | x | x | | | | | | |
| `enquiries.manage` | x | x | | | | x | | |
| `settings.manage` | x | | | | | | | |
| `admins.manage` | x | | | | | | | |
| `audit.view` | x | | | | | | | |

The late-payment refund on an order (`orders.refund-late-payment`) stays on `orders.confirm`, so Operations
keeps it without seeing the payments screen (D26).

**After sign-in** (`Admin\Support\AdminHome`) an admin goes to the page they asked for if their role
may open it, otherwise to the first sidebar page it may open: the Dashboard, or Homepage for a
Content editor. `/admin`, the logo and the breadcrumb home icon do the same.

Every route is permission-gated. Missing endpoint authorization is on the security
checklist, and an admin panel is exactly where it tends to be forgotten.
