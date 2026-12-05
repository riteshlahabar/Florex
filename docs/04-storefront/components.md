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
  header-actions wishlist, cart with item count, account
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
| `x-storefront.header` | `settings` plus cart count — see below |
| `x-storefront.search` | `settings` |
| `x-storefront.nav` | `menus` header |
| `x-storefront.footer` | `menus` footer locations plus `settings` |
| `x-storefront.breadcrumbs` | Passed per page |

`StorefrontChromeComposer` is bound to the layout component, so no page can render without
its navigation — a controller that forgot to pass menus would otherwise render a page with
no nav. It is bound to the layout rather than with a wildcard so an admin or API view never
pays for a menu query it does not use.

### Open: the cart badge always reads 0

`x-storefront.header` takes `cartCount` as a prop and the layout defaults it to `0`.
**Nothing supplies it**, so the badge reads `0` on every page for every visitor, including
a customer with a full cart.

This does not need Livewire. Livewire would make the badge update without a page load; a
server-rendered count is correct in the meantime, and a count that is always wrong is worse
than no badge. What it needs is one read the Cart module does not expose yet:

- `CartRepository` has no count method — `findForUser` / `findForSession` both eager-load
  `items.variant.product`, which is far too much for a badge.
- `GetCartAction` **creates** a cart when there is none, so it must not be called from the
  chrome: that would write a `carts` row for every visit, bots included.

So it wants a `Cart\Actions\CountCartItemsAction` over a new `CartRepository::countItems()`
that takes the user id or the guest session token and returns an int without creating
anything, plus a composer on `components.layouts.storefront` registered by
`CartServiceProvider` — in the Cart module rather than in Content, so Content does not
take a dependency on Cart.

Left undone deliberately: the Action and the repository are Cart-module internals, outside
the Phase 3 session's ownership. The route, the view and the prop are all in place, so this
is one Action and one composer away.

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
| `x-product.display-price` | Calls `GetDisplayPriceAction` - the single "which variant do we quote" rule |
| `x-product.rating` | Stars plus counts |

The gallery, the variant list, the PIN-check form and the review list are **inline in
`storefront/product/show.blade.php`**, not components. An earlier draft of this table
listed them as `x-product.gallery`, `x-product.variant-picker`, `x-product.pin-check` and
`x-review.list`; none of those files exist. They appear on one page each, and a component
earns its existence by being repeated — `CLAUDE.md` forbids speculative code. If the
Livewire rewrite extracts them, the names above are the ones to use.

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
| `x-form.field` | The wrapper. Carries `data-invalid` and renders the inline message |
| `x-form.label` | Renders the **red asterisk** for required fields, and nowhere else |
| `x-form.input` | Text/tel/number/search control |
| `x-form.select` | Options as a `value => label` map |
| `x-form.textarea` | Same wrapper, multi-line |
| `x-form.error-summary` | Summary block at the top, each entry linking to its own field |

Centralising these is what makes the form standard automatic rather than remembered.
`x-form.field` is where the standard actually lives: the three controls each render
themselves inside it, so `data-invalid`, the asterisk and the inline message cannot be
forgotten on a new form.

**The scroll-to-first-invalid behaviour belongs to the JS**, not to the error summary:
`resources/js/storefront/form-errors.js` looks for `[data-invalid="true"]`, which only
`x-form.field` sets. A control that marks itself invalid instead is therefore invisible to
it.

The inline message carries `id="{field}-error"` and each control points at it with
`aria-describedby` when invalid. Those two halves were written in different files and
disagreed: `x-form.input` emitted the attribute while `x-form.field` rendered no id at
all, so it referenced a non-existent element and a screen-reader user got `aria-invalid`
with no message read out; `select` and `textarea` omitted the attribute entirely. All
three now share the one shape, asserted in `FormValidationMessagesTest`. **Admin forms
should reuse it rather than invent a second convention.**

## Livewire components

Used where interactivity needs server state:

`ShopFilters` · `CartManager` · `CheckoutForm` (PIN check, date and slot availability,
coupon) · `WishlistToggle` · `AddressBook` · `OtpLogin`.

Plain JS from the prototype is kept for purely visual behaviour - sliders, galleries,
accordions.

## Rule

A component never queries the database. It receives resolved data from the view, which
received it from an Action. No queries in Blade.
