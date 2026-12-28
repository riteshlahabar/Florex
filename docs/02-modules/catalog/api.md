# Catalog - API

Prefix `/api/v1`. Catalogue reads are **public**; prices only for approved customers (D21).

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/categories` | Active menu categories, one flat level, menu-ordered (`children` is always `[]`, kept for the app) |
| `GET` | `/colours` | Colour filter options |
| `GET` | `/products` | List with filters, sort and pagination |
| `GET` | `/products/{slug}` | Detail - gallery, variants, contains, care, reviews |
| `GET` | `/products/{slug}/related` | Related products |
| `GET` | `/products/{slug}/reviews` | Approved reviews, paginated, rating breakdown |
| `POST` | `/products/{slug}/reviews` | **Auth**, throttled `review` (5/min per customer). Submit a review - created as pending |
| `GET` | `/search` | Search with pagination |

## Questions and reports (added 25-12-2026)

- `GET /products/{slug}/questions?page=&per_page=`: `id`, `question`, `author` ("Asha K."),
  `asked_on`, `asked_on_iso`, `answer`, `answered_on`, `answered_on_iso` (the last three null until
  answered). Published only.
- `POST /products/{slug}/questions` (**auth**) `{question}` -> 201 `{status: "pending", message}`.
- `POST /products/{slug}/report/{target}/{id}` (**auth**) `{reason, note?}` -> 201 `{message}`.
  `target`: `review`, `question` or `answer` (`id` is the review's, or the question's for the last two).
  `reason`: `spam`, `offensive`, `wrong`, `other`; labels are `questions.reason_*` in `/content/settings`.
  404 for anything not public or the customer's own; `ALREADY_REPORTED` the second time.
- Both writes: 3 a minute and 20 a day per customer. No approval is needed, as for reviews.
- Every word on these screens is in the `questions.*` settings.

## Review state for the app

`GET /products/{slug}` returns `my_review_status`: `null` for a guest or a caller who has
not reviewed the product, else `pending`, `approved` or `rejected` - the signed-in caller's
own review only (the bearer token is read optionally; the route stays public). It is added
in the controller, never cached with the product detail.

## Query parameters on `/products`

`category`, `colour[]`, `min_paise`, `max_paise`, `sort`, `q`, `page`, `per_page`.

`per_page` is capped server-side; `sort` is validated against an allow-list
(`ProductSort::accepted()`: the six sorts and their older `price_asc`-style spellings). A price sort
from anyone who may not see prices is answered in `featured` order.

## Price shape

Every price is returned as **both** integer paise and a display string, so the Flutter
client never does currency maths:

```
price            -> { paise: 79500,  display: "INR 795" }
mrp              -> { paise: 109500, display: "INR 1,095" }
discount_percent -> 27
```

`discount_percent` is derived server-side, never stored.

## Resources

`CategoryResource`, `ProductListResource` (lean, for grids), `ProductDetailResource`
(full), `VariantResource`, `ReviewResource`.

Images are returned as a **size map**, so the app does not pull full-resolution webp over
mobile data.

## Variant photos (18-12-2026)

Each variant in `GET /products/{slug}` (`product.variants[]`) carries:

| Field | Shape |
|---|---|
| `image` | URL of the variant's **first** photo, or `null`. Unchanged for older app versions |
| `images` | `[url, ...]` - all of the variant's photos (up to 5) in order, `[]` when it has none |

With no photos of its own the app shows the product's `images`, as the website does. The
photos are eager-loaded (`variants.images`), one query however many variants
(`VariantImagesApiTest`).

## Stock status (25-12-2026)

Added next to `is_in_stock`, which is unchanged, on every product card, the product and each variant:
`stock_status` is `in_stock`, `low_stock` or `out_of_stock`. Show "Low stock" for `low_stock`; a missing or
unknown value means use `is_in_stock`. How many are left is not part of it. A product is `low_stock` only when
none of its variants has plenty.

## Quantities, labels and details (28-12-2026)

See [endpoints](../../03-api/endpoints.md#products-booking-and-coupons-28-12-2026). `min_price` / `max_price`
work on `/products` and `/search` for an approved customer only; for anyone else they are ignored, so prices
cannot be guessed from the results.

## Variant unit (18-12-2026)

A variant's price and stock count one unit of it (`Catalog\Enums\VariantUnit`). Each
`product.variants[]` item, each card (for the quoted variant), the product itself (for
`price_from`) and - in other modules - each cart line's `variant` and each order line carry
`VariantUnit::toApi()`:

| Field | Example |
|---|---|
| `unit` | `"kg"` - key: `piece`, `bundle`, `kg`, `dozen`, `pack`, `bunch`, `stem`, `box` |
| `unit_label` | `"kg"` - show the price as `₹350 / kg` |
| `unit_label_plural` | `"kg"` (`"bundles"` for bundle) - show a quantity as `3 kg`, `2 bundles` |

An order line's unit is the one it was placed with (`order_items.unit`).
