# FLOREX Documentation Index

Master map of all project documentation. **Start here.**

Project rules and conventions live in [`../CLAUDE.md`](../CLAUDE.md).
Live progress lives in [`STATUS.md`](STATUS.md).

---

## 00 — Overview

| Doc | Contents |
|---|---|
| [project-brief.md](00-overview/project-brief.md) | What FLOREX is, who it serves, the two clients |
| [business-rules.md](00-overview/business-rules.md) | The five hard rules, in full detail |
| [decisions.md](00-overview/decisions.md) | Decision log — what was chosen, why, what was rejected |
| [conventions.md](00-overview/conventions.md) | Money in paise, IST, date formats, naming, SKUs |
| [glossary.md](00-overview/glossary.md) | Domain terms: slot, serviceable PIN, variant, confirmation |

## 01 — Architecture

| Doc | Contents |
|---|---|
| [modular-monolith.md](01-architecture/modular-monolith.md) | Module layout, ServiceProviders, boundaries |
| [request-lifecycle.md](01-architecture/request-lifecycle.md) | Controller → FormRequest → Action → Repository |
| [database-schema.md](01-architecture/database-schema.md) | All tables, grouped by module, with relationships |
| [order-lifecycle.md](01-architecture/order-lifecycle.md) | Order states, transitions, refund branches |
| [caching.md](01-architecture/caching.md) | Settings/content caching and invalidation |

## 02 — Modules

Each module folder is documented **function-wise**:
`README.md` (overview) · `schema.md` (tables) · `actions.md` (use cases) · `api.md` (endpoints) · `admin.md` (admin screens)

| Module | Responsibility |
|---|---|
| [customers/](02-modules/customers/README.md) | Users (keyed by mobile number), sign-in codes, addresses, device tokens |
| [catalog/](02-modules/catalog/README.md) | Categories, colours, products, variants, images, reviews |
| [delivery/](02-modules/delivery/README.md) | Serviceable PIN codes, slots, capacity, blackout dates |
| [cart/](02-modules/cart/README.md) | Cart, cart items, price snapshots |
| [orders/](02-modules/orders/README.md) | Order placement, new-order confirmation (dashboard), status history |
| [payments/](02-modules/payments/README.md) | Razorpay orders, signature verification, webhooks, refunds |
| [offers/](02-modules/offers/README.md) | Coupons, redemptions, offer collections |
| [content/](02-modules/content/README.md) | Settings, pages, FAQs, banners, home sections, menus, media |
| [notifications/](02-modules/notifications/README.md) | FCM, email, SMS, templates, in-app centre |
| Admin | Admin users, role enum, auth, navigation, change log - documented under [05-admin](05-admin/screens.md) |

## 03 — API

| Doc | Contents |
|---|---|
| [conventions.md](03-api/conventions.md) | Response envelope, error codes, pagination, versioning |
| [authentication.md](03-api/authentication.md) | WhatsApp one-time code → Sanctum exchange, token refresh |
| [endpoints.md](03-api/endpoints.md) | Complete `/api/v1` surface |
| [flutter-notes.md](03-api/flutter-notes.md) | Dio client, error mapping, image sizes, version gate |

## 04 — Storefront

| Doc | Contents |
|---|---|
| [design-source.md](04-storefront/design-source.md) | What's in `FLOREX.zip` and how it is used |
| [pages.md](04-storefront/pages.md) | All 23 pages mapped to routes and views |
| [dynamic-content.md](04-storefront/dynamic-content.md) | Every element the admin controls |
| [components.md](04-storefront/components.md) | Blade components and the Livewire components (status of each) |

## 05 — Admin

| Doc | Contents |
|---|---|
| [cuba-integration.md](05-admin/cuba-integration.md) | What was taken from Cuba, the layout, Vite/SCSS wiring, sidebar |
| [screens.md](05-admin/screens.md) | Every admin screen and its module |
| [staff-guide.md](05-admin/staff-guide.md) | Short guide for shop staff: daily work in the admin panel |
| [tables.md](05-admin/tables.md) | Livewire table standard, pagination, import/export |

## 06 — Integrations

| Doc | Contents |
|---|---|
| [mail.md](06-integrations/mail.md) | Admin-editable SMTP credentials, the test email, sending the sign-in code |
| [firebase.md](06-integrations/firebase.md) | FCM push only - Firebase no longer authenticates anyone |
| [google.md](06-integrations/google.md) | Sitemap, structured data, social tags, Google Analytics 4, Search Console |
| [razorpay.md](06-integrations/razorpay.md) | Order creation, verification, webhook, refunds |
| [whatsapp.md](06-integrations/whatsapp.md) | WhatsApp service: setup, QR code, sign-in codes, order updates |
| [sms.md](06-integrations/sms.md) | Driver interface, DLT/TRAI registration requirement |

## 07 — Operations

| Doc | Contents |
|---|---|
| [setup.md](07-operations/setup.md) | Local setup, Boost install, MySQL, npm |
| [queues-scheduler.md](07-operations/queues-scheduler.md) | Queue worker, scheduler, delivery reminders |
| [security-checklist.md](07-operations/security-checklist.md) | Pre-completion security scan |
| [deployment.md](07-operations/deployment.md) | Production requirements and env |
| [backup-restore.md](07-operations/backup-restore.md) | Nightly backup, weekly copy, restore and rehearsal steps |
| [monitoring.md](07-operations/monitoring.md) | Emails about errors, failed jobs, backups, scheduler and worker |

---

## Build phases

| Phase | Scope | Status |
|---|---|---|
| 0 | Groundwork — Boost, MySQL, modules, helpers | See [STATUS.md](STATUS.md) |
| 1 | Schema + domain Actions | " |
| 2 | API v1 — unblocks the Flutter team | " |
| 3 | Storefront Blade on real data | " |
| 4 | Cuba admin | " |
| 5 | Notifications across channels | " |
