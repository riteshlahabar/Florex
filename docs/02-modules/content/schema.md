# Content - Schema

## `settings`

`key` (**unique**), `value` (text), `group`, `type` (`string`, `text`, `boolean`,
`integer`, `image`, `json`).

Key groups and examples:

| Group | Keys |
|---|---|
| `brand` (Company profile) | `brand.logo`, `brand.favicon`, `brand.name`, `brand.tagline`, plus `contact.phone`, `contact.email`, `contact.whatsapp` and FLOREX's own address `contact.address`, `contact.area`, `contact.city`, `contact.landmark`, `contact.district`, `contact.state`, `contact.pincode` (standard order; blank parts are skipped). A key's prefix need not match its group: these keep `contact.` so their readers are unchanged (moved 18-12-2026) |
| `topstrip` | `topstrip.enabled`, `topstrip.text` |
| `app` (Mobile app) | `app.intro_enabled`, and `app.intro_1_title`, `_text`, `_image` to `app.intro_3_*`: the intro screens. One with no title is left out. Defaults in `Support\IntroCopy` |
| `contact` (hidden in admin) | `contact.delivery_area`, `contact.topics`. `contact.map_embed` was removed 18-12-2026 |
| `social` | `social.facebook`, `social.instagram`, `social.youtube`: full web addresses, shown as footer icons |
| `offers` | `offers.banner_coupon_code`, `offers.banner_title`, `offers.banner_text`; not in the public API |
| `delivery` | `delivery.min_lead_days`, `delivery.max_advance_days`, `delivery.order_cutoff_time`, `delivery.min_notice_hours`, `delivery.day_monday` ... `day_sunday`, `delivery.default_charge_paise`, `delivery.free_delivery_threshold_paise` |
| `shop` | `shop.per_page`, `shop.sort_options` (`ProductSort` value => label), `shop.empty_state_text` |
| `checkout` | `checkout.notice_text`, `checkout.payment_methods` |
| `seo` | `seo.default_title`, `seo.default_description`, `seo.share_image` |
| `analytics` | `analytics.ga4_id`, `analytics.consent_text`, `analytics.consent_accept`, `analytics.consent_decline`, `analytics.consent_change`; not in the public API |
| `questions` | the words of product questions and reports (`Catalog\Support\QuestionCopy`) |
| `cart` | `cart.expiry_days` |
| `mail` | `mail.mailer`, `mail.host`, `mail.port`, `mail.encryption`, `mail.username`, `mail.password`, `mail.from_address`, `mail.from_name` |
| `otp` | `otp.code_length`, `otp.ttl_minutes`, `otp.resend_seconds`, `otp.max_attempts`, `otp.email_subject`, `otp.email_body` |

Setting types: `string`, `text`, `boolean`, `integer`, `image`, `json`, plus `select` (a
fixed option list from `SettingOptions`) and `password` (encrypted with the application
key, masked everywhere, excluded from import and export).

The **mail** group holds live credentials, by decision D18: sign-in depends on email, so
the mailbox must be changeable in the panel and provable from it. Razorpay credentials
are **not** settings - they live in `.env`.

## `pages`

`slug` (unique), `title`, `body` (rich text), `is_published`, `meta_title`,
`meta_description`.

Seeded from the prototype: `about`, `contact`, `delivery`, `policies`. Policies may be
split into several pages (privacy, terms, refund, shipping).

## `faqs`

`category`, `question`, `answer`, `sort_order`, `is_active`.

## `banners`

`home_section_id` (the banner slider section that owns it, cascade delete), `title`, `subtitle`,
`image`, `mobile_image`, `cta_text`, `cta_link` (all nullable except `image`), `sort_order`.

Banners are uploaded on their slider section's form and belong to it (18-12-2026). Uploaded
slides carry only `image` and `sort_order`; the text, phone image and link columns are filled
only on banners moved in from the old Banners screen by `2026_12_18_170000`, which also
dropped `starts_at`, `ends_at` and `is_active` (nothing could set them any more).
`home_section_id` stays nullable at the database level; every write sets it.

## `home_sections`

`type`, `title`, `subtitle`, `config` (json), `sort_order`, `is_active`.

| `type` | `config` holds |
|---|---|
| `hero_slider` | `seconds_per_slide` (2-30, default 5); the slides are its own `banners` rows |
| `category_grid` | `category_ids` (ticked on the form; empty = every menu category), columns |
| `product_carousel` | selection mode (manual, category, featured, newest, seasonal, popular, best_selling, offer), ids, limit |
| `cta_strip` | heading, text, button label, link, background image |
| `testimonials` | selected review ids, or auto by rating |
| `rich_text` | free copy block |

A fixed type list - see [D7](../../00-overview/decisions.md). `usp_badges` (why-us badges) was
removed 18-12-2026; `2026_12_18_170100` deletes its rows.

## `menus` and `menu_items`

`menus`: `location` (`header`, `footer_account`, `footer_explore`, `footer_service`),
`name`.

`menu_items`: `menu_id`, `parent_id` (nullable), `label`, `url`, `icon` (nullable,
one of `Enums\MenuIcon`: home, shop, categories, offers, about, contact, flower,
heart, user, cart, delivery, help), `sort_order`, `is_active`. The API returns
`icon` on each menu item so the app can draw the same icon.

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
