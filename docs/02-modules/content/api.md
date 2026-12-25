# Content - API

Prefix `/api/v1`. All public, all cached.

These endpoints exist because the **Flutter home screen is admin-driven too**. The app and
the website render the same content rows.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/content/bootstrap` | One call: settings, menus, banners, home sections |
| `GET` | `/content/home` | Resolved home sections only |
| `GET` | `/content/settings` | Public settings map |
| `GET` | `/content/menus/{location}` | A navigation menu |
| `GET` | `/content/pages/{slug}` | A CMS page |
| `GET` | `/content/faqs` | FAQs grouped by category |
| `POST` | `/content/contact` | Submit the enquiry form - rate-limited |

## `GET /content/bootstrap`

The app calls this once on launch. Returning settings, menus, banners and home sections
together avoids four round trips on a cold start over mobile data.

`settings` includes the `app` group (the intro screens; pictures as absolute URLs). `versions.<platform>`
is `{minimum, latest, store_url}` from `.env`.

The app reads its policy links from `GET /content/menus/footer_service`: every link there that is a CMS page
is shown in its menu.

Carries an `ETag`, so a warm app start is a `304` rather than a payload.

## `GET /content/home`

Sections come back **resolved and ordered**, each with its type and ready-to-render data:

```
type   -> "product_carousel"
title  -> "Featured Flowers"
items  -> [ ...ProductListResource... ]
```

The client switches on `type` and renders. Adding a section in admin changes the app home
screen with no app release - which is the point of D6.

An unknown `type` must be **skipped silently** by the client, so a new section type does
not break older app versions.

### Banner slider (`type: hero_slider`)

`config.seconds_per_slide` (2-30) is the autoplay interval. `items` are the slides in order,
each `{id, title, subtitle, image, mobile_image, cta_text, cta_link}` - the names the app
already reads. `image` is an absolute URL; `mobile_image` is the absolute URL of the banner's
phone image (uploaded per banner on the slider form), or of `image` when it has none. An uploaded slide has no text of its own, so its
`title` / `subtitle` are the section's; `cta_*` are null except on banners moved in from the
old Banners screen. `config.banner_ids` and `autoplay_seconds` are gone (18-12-2026).

`usp_badges` is no longer sent (the type was removed); clients already skip unknown types.

## Public settings only

`/content/settings` exposes a whitelisted subset. Internal keys are never serialised, and
Razorpay credentials are not settings at all - they live in `.env`. The mail and OTP
setting groups are admin-editable but never exposed here.

## Images

Every image is a size map, so the app never pulls a full-resolution webp over mobile data.
