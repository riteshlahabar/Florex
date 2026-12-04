# Content - Schema

## `settings`

`key` (**unique**), `value` (text), `group`, `type` (`string`, `text`, `boolean`,
`integer`, `image`, `json`).

Key groups and examples:

| Group | Keys |
|---|---|
| `brand` | `brand.logo`, `brand.favicon`, `brand.name`, `brand.tagline` |
| `topstrip` | `topstrip.enabled`, `topstrip.text` |
| `contact` | `contact.address`, `contact.email`, `contact.phone`, `contact.whatsapp`, `contact.map_embed` |
| `social` | `social.facebook`, `social.instagram`, and so on |
| `delivery` | `delivery.min_lead_days`, `delivery.max_advance_days`, `delivery.default_charge_paise` |
| `shop` | `shop.per_page`, `shop.sort_options`, `shop.empty_state_text` |
| `checkout` | `checkout.notice_text`, `checkout.payment_methods` |
| `seo` | `seo.default_title`, `seo.default_description` |
| `cart` | `cart.expiry_days` |

Razorpay and Firebase credentials are **not** settings - they live in `.env`.

## `pages`

`slug` (unique), `title`, `body` (rich text), `is_published`, `meta_title`,
`meta_description`.

Seeded from the prototype: `about`, `contact`, `delivery`, `policies`. Policies may be
split into several pages (privacy, terms, refund, shipping).

## `faqs`

`category`, `question`, `answer`, `sort_order`, `is_active`.

## `banners`

`title`, `subtitle`, `image`, `cta_text`, `cta_link`, `sort_order`, `starts_at`,
`ends_at`, `is_active`.

The date window lets the client schedule a festival banner in advance.

## `home_sections`

`type`, `title`, `subtitle`, `config` (json), `sort_order`, `is_active`.

| `type` | `config` holds |
|---|---|
| `hero_slider` | which banners, autoplay interval |
| `category_grid` | category ids, columns |
| `product_carousel` | selection mode (manual, category, featured, newest, offer), ids, limit |
| `cta_strip` | heading, text, button label, link, background image |
| `testimonials` | selected review ids, or auto by rating |
| `usp_badges` | repeatable icon plus label |
| `rich_text` | free copy block |

A fixed type list - see [D7](../../00-overview/decisions.md).

## `menus` and `menu_items`

`menus`: `location` (`header`, `footer_account`, `footer_explore`, `footer_service`),
`name`.

`menu_items`: `menu_id`, `parent_id` (nullable), `label`, `url`, `sort_order`,
`is_active`.

Replaces the prototype hardcoded nav and its three footer columns.

## `media`

`path`, `disk`, `mime`, `size`, `width`, `height`, `alt`, `uploaded_by`.

Backs every image field above. Variants are generated for responsive delivery.

## `contact_submissions`

`name`, `contact`, `topic`, `order_number` (nullable), `message`, `status`
(`new`, `in_progress`, `closed`), `handled_by`, `handled_at`.

Topics seeded from the prototype: product enquiry, order support, delivery enquiry,
payment enquiry, other.

## `notification_templates`

`event`, `channel`, `subject`, `body`, `is_active`, **unique on (`event`, `channel`)**.

## Models

`Setting`, `Page`, `Faq`, `Banner`, `HomeSection`, `Menu`, `MenuItem`, `Media`,
`ContactSubmission`, `NotificationTemplate`.
