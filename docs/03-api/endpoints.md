# API v1 - Complete Endpoint Surface

Prefix `/api/v1`. `P` public, `A` requires a Sanctum token, `G` works either way.

## Auth and profile

| | Method | Path |
|---|---|---|
| P | `POST` | `/auth/otp/send` |
| P | `POST` | `/auth/otp/verify` |
| A | `POST` | `/auth/refresh` |
| A | `POST` | `/auth/logout` |
| A | `GET` | `/me` |
| A | `PATCH` | `/me` |
| A | `POST` | `/me/avatar` |
| A | `DELETE` | `/me/avatar` |
| A | `POST` | `/me/deletion/code` |
| A | `POST` | `/me/deletion` |

## Content - drives the app home screen

| | Method | Path |
|---|---|---|
| P | `GET` | `/content/bootstrap` |
| P | `GET` | `/content/home` |
| P | `GET` | `/content/settings` |
| P | `GET` | `/content/menus/{location}` |
| P | `GET` | `/content/pages/{slug}` |
| P | `GET` | `/content/faqs` |
| P | `POST` | `/content/contact` |

`/content/home` (and the sections in `/content/bootstrap`): a `hero_slider` section's
`items` are its banners in order (`image` absolute URL, `title` / `subtitle` falling back to
the section's) and `config.seconds_per_slide` (2-30) is the autoplay interval. `usp_badges`
is no longer sent. See [content api](../02-modules/content/api.md).

## Catalog

| | Method | Path |
|---|---|---|
| P | `GET` | `/categories` |
| P | `GET` | `/colours` |
| P | `GET` | `/products` |
| P | `GET` | `/products/{slug}` |
| P | `GET` | `/products/{slug}/related` |
| P | `GET` | `/products/{slug}/reviews` |
| A | `POST` | `/products/{slug}/reviews` - throttled `review`; the detail's `my_review_status` and order items' `is_reviewed` show what is already reviewed |
| P | `GET` | `/products/{slug}/questions` - published questions with their answers, paginated |
| A | `POST` | `/products/{slug}/questions` - body `question` (4-1000 characters); waits for staff; throttled `question` |
| A | `POST` | `/products/{slug}/report/{target}/{id}` - `target` is `review`, `question` or `answer`; body `reason`, `note`; throttled `report` |
| P | `GET` | `/search` |

Each variant in `/products/{slug}` has `image` (first photo URL or null, unchanged) and, added
18-12-2026, `images` (all photo URLs in order, up to 5). See `02-modules/catalog/api.md`.

**Variant unit (18-12-2026).** A variant's price and stock count one *unit* of it. Every
variant in `/products/{slug}` (`product.variants[]`), every card (`/products`, `/search`,
related, home carousels, wishlist; the unit of the quoted variant), `product` itself (for `price_from`),
every cart line's `variant`, every item of `/orders/quote` (29-12-2026) and every order line carries:

| Field | Example | Notes |
|---|---|---|
| `unit` | `"bundle"` | key: `piece` `bundle` `kg` `dozen` `pack` `bunch` `stem` `box` |
| `unit_label` | `"bundle"` | singular - show `₹500 / bundle` |
| `unit_label_plural` | `"bundles"` | for a quantity other than 1 - `2 bundles`, `3 kg` |

Order lines (`/orders/{orderNumber}` `items[]`) give the unit **as placed** (`order_items.unit`),
not the variant's current one.

### Products, booking and coupons (28-12-2026)

All additions; nothing was renamed or removed.

| Where | Added |
|---|---|
| every card and variant | `min_quantity`, `quantity_step`, `max_quantity` (a card: of the quoted variant) |
| variant, cart line | `stems_per_pack` (integer or null) |
| card, product | `labels`: any of `seasonal`, `popular`, `best_selling` |
| product | `flower_type`, `variety`, `grade` (or null); `lead_time_days`; `delivery_date_rule` (`any`, `only`, `except`) with `delivery_dates` (dd-mm-yyyy) |
| cart line | the three quantity fields and `is_quantity_allowed` |
| `/delivery/dates`, `/delivery/slots` | `?product=slug`; without it, a signed-in caller's cart decides |
| variant unit | the keys `stem` and `box` |

Start a quantity at `min_quantity` and move by `quantity_step`; anything else is `QUANTITY_NOT_ALLOWED` on
`/cart/items`, `/orders/quote` and `/orders`. Coupon answers keep their shape; a refusal's message says why.

## Delivery - business rules 1, 2, 4

| | Method | Path |
|---|---|---|
| P | `GET` | `/delivery/check/{pincode}` |
| P | `GET` | `/delivery/dates` |
| P | `GET` | `/delivery/slots` |

## Cart and wishlist

| | Method | Path |
|---|---|---|
| G | `GET` | `/cart` |
| G | `POST` | `/cart/items` |
| G | `PATCH` | `/cart/items/{id}` |
| G | `DELETE` | `/cart/items/{id}` |
| G | `DELETE` | `/cart` |
| G | `POST` | `/cart/coupon` |
| G | `DELETE` | `/cart/coupon` |
| A | `POST` | `/cart/merge` |
| A | `GET` | `/wishlist` |
| A | `POST` | `/wishlist` |
| A | `DELETE` | `/wishlist/{productId}` |

## Addresses

| | Method | Path |
|---|---|---|
| A | `GET` | `/addresses` |
| A | `POST` | `/addresses` |
| A | `PATCH` | `/addresses/{id}` |
| A | `DELETE` | `/addresses/{id}` |
| A | `POST` | `/addresses/{id}/default` |

Fields: [customers/api.md](../02-modules/customers/api.md#address-fields).

## Offers

| | Method | Path |
|---|---|---|
| P | `GET` | `/offers` |
| P | `GET` | `/offers/{slug}` |
| A | `POST` | `/coupons/validate` |

## Orders

| | Method | Path |
|---|---|---|
| A | `POST` | `/orders/quote` |
| A | `POST` | `/orders` |
| A | `GET` | `/orders` - `?status=active\|past`, `?q=` order-number search; see [orders/api.md](../02-modules/orders/api.md) |
| A | `GET` | `/orders/{orderNumber}` |
| A | `GET` | `/orders/{orderNumber}/tracking` |
| A | `POST` | `/orders/{orderNumber}/pay` - pay now, or again |
| A | `POST` | `/orders/{orderNumber}/cancel` |

## Payments

| | Method | Path |
|---|---|---|
| A | `POST` | `/payments/verify` |
| A | `GET` | `/payments/{orderNumber}` |
| P | `POST` | `/webhooks/razorpay` |

The webhook is public but **signature-verified** - that is its authentication.

`POST /orders` and `POST /orders/{orderNumber}/pay` return the order in `data` with `data.payment`:

```
{ "required": bool, "test_mode": bool, "gateway": "razorpay", "key_id": string|null,
  "razorpay_order_id": string|null, "amount_paise": int, "currency": "INR",
  "order_number": string, "name": string,
  "prefill": { "name": string, "email": string, "contact": string }, "expires_at": string|null }
```

- `required` false: nothing left to pay (already paid, or the bypass).
- `required` true with `razorpay_order_id` null: Razorpay could not be reached; offer Pay now.
- `POST /payments/verify` `{ razorpay_order_id, razorpay_payment_id, razorpay_signature }` returns the
  updated order.
- `GET /payments/{orderNumber}` returns `order_number`, `status`, `status_label`, `payment_status`,
  `payment_status_label`, `is_awaiting_payment`.
- `POST /orders/quote` also returns `payment_test_mode` (bool).

All need an approved customer. Fields and error codes:
[payments/api.md](../02-modules/payments/api.md).

## Notifications and devices

| | Method | Path |
|---|---|---|
| A | `GET` | `/notifications` |
| A | `GET` | `/notifications/unread-count` |
| A | `POST` | `/notifications/{id}/read` |
| A | `POST` | `/notifications/read-all` |
| A | `DELETE` | `/notifications/{id}` |
| A | `GET` | `/notifications/preferences` |
| A | `PATCH` | `/notifications/preferences` |
| A | `POST` | `/devices` |
| A | `DELETE` | `/devices/{token}` |

## App meta

| | Method | Path |
|---|---|---|
| P | `GET` | `/app/version` |

Returns the minimum supported and latest version per platform, so an outdated app can
prompt an update.

## IDOR surfaces

`/addresses/{id}`, `/cart/items/{id}`, `/orders/{orderNumber}`, `/payments/{orderNumber}`,
`/payments/verify` (by Razorpay order id), `/notifications/{id}`.

Every one resolves through a **caller-scoped Repository method**, never a bare
`Model::find($id)`, and returns **404** rather than 403 when not owned.
