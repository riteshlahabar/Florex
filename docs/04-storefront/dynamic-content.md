# Dynamic Content Map

Every storefront element the admin controls. **If a customer can read it, an admin can
edit it.** No hardcoded copy in storefront Blade.

## Global chrome

| Element | Source |
|---|---|
| Logo, favicon | `settings` - `brand.*` |
| Brand name, tagline | `settings` |
| Top strip text, and on/off | `settings` - `topstrip.*` |
| Search placeholder | `settings` |
| Header navigation | `menus` location `header` |
| Footer columns and links | `menus` locations `footer_account`, `footer_explore`, `footer_service` |
| Social links (footer icons; a blank one is not shown) | `settings` - `social.*` |
| Contact details, WhatsApp number | `settings` - `contact.*` |
| Copyright | `settings` |
| Default SEO, sharing picture | `settings` - `seo.*` |
| Google Analytics ID and cookie question | `settings` - `analytics.*` |
| Product questions and report page copy, report reasons | `settings` - `questions.*` |

## Homepage

Composed of **typed, orderable sections** from `home_sections`:

| Section type | Configurable |
|---|---|
| `hero_slider` | Which banners, autoplay interval |
| `category_grid` | Categories, column count |
| `product_carousel` | Selection mode - manual, category, featured, newest, offer - plus limit |
| `cta_strip` | Heading, text, button label and link, background |
| `testimonials` | Chosen reviews, or auto by rating |
| `usp_badges` | Icon and label repeater |
| `rich_text` | Free copy block |

Sections are added, retitled, reordered and toggled in admin. A fixed type list, so the
layout cannot be broken. See [D7](../00-overview/decisions.md).

## Shop and category

| Element | Source |
|---|---|
| Categories, images, descriptions, order, menu visibility | `categories` |
| Category page title, description and the text under its products | `categories` - `meta_title`, `meta_description`, `seo_text` |
| Colour filter options | `colours` |
| Sort options | `settings` - `shop.sort_options` |
| Products per page | `settings` - `shop.per_page` |
| Page heading and intro copy | `pages` or section content |
| Nashik delivery badge text | `settings` |
| *Need help choosing* card | `settings` |
| Empty-state copy | `settings` - `shop.empty_state_text` |

## Product detail

Product fields, gallery, variants and prices from `Catalog`. Also admin-managed: the PIN
check helper copy, the offers line, the earliest-delivery message, related products
(manual or rule), and which reviews appear (moderation).

## Cart and checkout

| Element | Source |
|---|---|
| Delivery time slots | `delivery_slots` |
| Selectable dates | the `delivery.*` booking settings, `delivery_blackout_dates`, `delivery_slot_closures`, and the products' lead time and dates (`BookingRules`) |
| Serviceable PIN codes | `service_pincodes` |
| Delivery charges | per PIN, or `delivery.default_charge_paise` |
| Coupons | `coupons` |
| Payment method toggles | `settings` - `checkout.payment_methods` |
| Advance-booking notice | `settings` - `checkout.notice_text` |
| Payment notice, payment badge and payment FAQs | stored text; the shipped wording follows the methods on offer (`PaymentWording`), edited wording is shown as is |
| Tax rules | `settings` |

## Information pages

`pages` for about, contact, delivery, policies. `faqs` for the FAQ page, grouped by
category and ordered. `offers` for the Offers page, and its coupon
banner from `settings` - `offers.banner_*` (shown only while that coupon can be used).

## Account pages

Mostly customer data, but the static copy is editable - the *Need a hand* help card, the
dashboard welcome line, and the empty-state text for orders, wishlist and addresses.

## Order status labels

`status_label` per order state comes from admin-managed content, so the client can reword
customer-facing status text. The constraint: `awaiting_confirmation` must never read as
confirmed - business rule 5.

## Seeding

Seeders load the prototype exact copy and images into every table above, so a fresh
install renders **identical to `FLOREX.zip`** rather than blank. Dynamic does not mean
empty. See [D6](../00-overview/decisions.md).

## Caching

Every read above is cached and invalidated on admin save. Uncached, a page render becomes
hundreds of queries. See [caching.md](../01-architecture/caching.md).
