# Storefront Pages

All 23 prototype pages mapped to routes and views. Every page renders **dynamic**
content - no hardcoded copy.

## Shopping

| Prototype | Route | Name | View |
|---|---|---|---|
| `index.html` | `/` | `home` | `storefront.home` |
| `pages/shop.html` | `/shop` | `shop` | `storefront.shop.index` |
| `pages/category.html` | `/category/{slug}` | `category` | `storefront.shop.index` |
| `pages/search.html` | `/search` | `search` | `storefront.shop.index` |
| `pages/product-details.html` | `/product/{slug}` | `product` | `storefront.product.show` |
| `pages/offers.html` | `/offers` | `offers` | `storefront.offers.index` |
| `pages/offers.html` | `/offers/{slug}` | `offer` | `storefront.offers.show` |

## Order journey

| Prototype | Route | Name | View |
|---|---|---|---|
| `pages/cart.html` | `/cart` | `cart` | `storefront.cart.index` |
| `pages/checkout.html` | `/checkout` | `checkout` | `storefront.checkout.index` |
| `pages/order-success.html` | `/order/{orderNumber}/success` | `order.success` | `storefront.order.success` |

The success page must say **received, awaiting confirmation** - not confirmed. Business
rule 5.

## Account - auth required

| Prototype | Route | Name | View |
|---|---|---|---|
| `pages/dashboard.html` | `/account` | `account.dashboard` | `storefront.account.dashboard` |
| `pages/profile.html` | `/account/profile` | `account.profile` | `storefront.account.profile` |
| `pages/addresses.html` | `/account/addresses` | `account.addresses` | `storefront.account.addresses` |
| `pages/wishlist.html` | `/account/wishlist` | `account.wishlist` | `storefront.account.wishlist` |
| `pages/my-orders.html` | `/account/orders` | `account.orders.index` | `storefront.account.orders.index` |
| `pages/order-details.html` | `/account/orders/{orderNumber}` | `account.orders.show` | `storefront.account.orders.show` |

Order routes use `order_number`, not `id` - it is what the customer sees, and it avoids
exposing a sequential key.

## Auth - redesigned

| Prototype | Route | Name | Note |
|---|---|---|---|
| `pages/login.html` | `/login` | `login` | **Redesigned** - phone entry, not email and password |
| `pages/register.html` | `/register` | `register` | **Redesigned** - merged into the OTP flow |
| new | `/login/verify` | `login.verify` | **New** - OTP entry screen, FLOREX styling |

One flow serves both sign-in and sign-up: verify the phone, and collect a name if the
customer is new. See [D4](../00-overview/decisions.md).

## Information - CMS pages

| Prototype | Route | Name | Source |
|---|---|---|---|
| `pages/about.html` | `/about` | `page` | `pages` table |
| `pages/contact.html` | `/contact` | `contact` | `pages` plus the enquiry form |
| `pages/faq.html` | `/faq` | `faq` | `faqs` table |
| `pages/delivery.html` | `/delivery` | `page` | `pages` table |
| `pages/policies.html` | `/policies` | `page` | `pages` table |

Information pages resolve through one `/{slug}` catch-all route backed by `pages`, so the
client can add a page without a code change. They therefore share one route name, `page`,
rather than having one each — `route('page', 'about')`.

**The slug is data, not code.** The seeded pages are `about`, `contact`, `delivery` and
`policies`, so the delivery page is at `/delivery`; an earlier draft of this table said
`/delivery-information`, which never existed. If the client renames a slug the URL moves
with it, which is the intended behaviour — so nothing should hardcode these paths. Links
to them belong in the admin-managed menus, and that is where they are.

### No `/categories` index

There is no category index page. The prototype had none: its category tiles linked
straight into the shop. Categories are reachable through `/category/{slug}`, the home
page's `category_grid` section and the shop sidebar.

This is worth stating because the **seeded header and footer menus both link to
`/categories`, which 404s** — the one broken link on a fresh install. Reported to Phase 1;
the fix is in `ContentMenusSeeder` (point it at `/shop`), not in a new route, unless the
client actually wants a category index.

## Dropped

| Prototype | Why |
|---|---|
| `pages/all-pages.html` | Prototype navigation index |
| `pages/approval-status.html` | The approval workflow was removed |

## Form pages and validation

`/checkout`, `/contact`, `/account/profile`, `/account/addresses`, `/login` all follow the
standard: red asterisk on required fields, per-field messages, and scroll-to-and-highlight
the first invalid field with its message inline.
