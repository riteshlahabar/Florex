# Storefront Blade Components

The prototype repeats its chrome in all 23 pages. Those repeats become components, so a
change to the header happens once.

## Layout

`resources/views/components/layouts/storefront.blade.php`

```
top-strip        settings-driven, dismissible, can be switched off
header
  logo           settings
  search         placeholder from settings
  header-actions wishlist, cart with live count, account
navbar           menu items from menus
{{ $slot }}
footer
  brand-column   tagline from settings
  link-columns   three footer menus
  social         settings
scripts
```

## Chrome components

| Component | Source of content |
|---|---|
| `x-storefront.top-strip` | `settings` |
| `x-storefront.header` | `settings` plus cart count |
| `x-storefront.search` | `settings` |
| `x-storefront.nav` | `menus` header |
| `x-storefront.footer` | `menus` footer locations plus `settings` |
| `x-storefront.breadcrumbs` | Passed per page |

## Home section components

One per `home_sections.type`, selected by a switch in the home view:

`x-sections.hero-slider` · `x-sections.category-grid` ·
`x-sections.product-carousel` · `x-sections.cta-strip` ·
`x-sections.testimonials` · `x-sections.usp-badges` · `x-sections.rich-text`

An unknown type renders nothing rather than erroring.

## Catalogue components

| Component | Notes |
|---|---|
| `x-product.card` | Grid tile - image, name, category, price, MRP, discount badge, wishlist |
| `x-product.price` | **The only place money is formatted.** Takes paise, renders INR |
| `x-product.gallery` | Main image plus thumbnail selection |
| `x-product.variant-picker` | Variants with their own prices |
| `x-product.pin-check` | PIN entry and serviceability result |
| `x-product.rating` | Stars plus counts |
| `x-review.list` | Approved reviews with rating breakdown |

`x-product.price` existing once is what keeps paise formatting consistent and stops a
float creeping in.

### Pricing: two rules that live outside the storefront

`x-product.price` formats money. It deliberately does **not** decide two things:

| Decision | Owner |
|---|---|
| Which variant a product quotes | `Catalog\Actions\GetDisplayPriceAction` |
| What discount percentage to show | the same Action, passed in as a prop |

Both are shared with the API's product Resources. They were briefly implemented twice —
once here, once in the API — and the two agreed, which is worse than it sounds: nobody
re-checks agreement, so the next pricing change silently breaks one side. The storefront
now holds no copy. `x-product.display-price` calls the Action; `x-product.price` takes a
`discountPercent` prop and renders no badge without one, which makes duplicating the
formula physically impossible rather than merely discouraged.

Two behaviours to leave alone:

- **The discount percentage rounds down.** A 19.9% saving advertises as 19%, never 20%.
  This is not a rounding preference — the number is a claim about money, and a regulator
  reads "20% off" literally. Do not "fix" it to `round()`.
- **No active variant renders *Currently unavailable*, not a missing price.** The product
  still appears in the grid, matching the API's `price: null, is_available: false`, so the
  two grids show the same rows. A price that fails to render must never read as free.

## Form components

| Component | Notes |
|---|---|
| `x-form.label` | Renders the **red asterisk** for required fields |
| `x-form.input` | Inline per-field error message |
| `x-form.select` | Same |
| `x-form.error-summary` | Scroll-to-and-highlight the first invalid field |

Centralising these is what makes the form standard automatic rather than remembered.

## Livewire components

Used where interactivity needs server state:

`ShopFilters` · `CartManager` · `CheckoutForm` (PIN check, date and slot availability,
coupon) · `WishlistToggle` · `AddressBook` · `OtpLogin`.

Plain JS from the prototype is kept for purely visual behaviour - sliders, galleries,
accordions.

## Rule

A component never queries the database. It receives resolved data from the view, which
received it from an Action. No queries in Blade.
