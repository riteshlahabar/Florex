# Catalog - API

Prefix `/api/v1`. Catalogue reads are **public** - prices are public.

| Method | Path | Purpose |
|---|---|---|
| `GET` | `/categories` | Active menu categories, one flat level, menu-ordered (`children` is always `[]`, kept for the app) |
| `GET` | `/colours` | Colour filter options |
| `GET` | `/products` | List with filters, sort and pagination |
| `GET` | `/products/{slug}` | Detail - gallery, variants, contains, care, reviews |
| `GET` | `/products/{slug}/related` | Related products |
| `GET` | `/products/{slug}/reviews` | Approved reviews, paginated, rating breakdown |
| `POST` | `/products/{slug}/reviews` | **Auth.** Submit a review - created as pending |
| `GET` | `/search` | Search with pagination |

## Query parameters on `/products`

`category`, `colour[]`, `min_price`, `max_price`, `sort`, `q`, `page`, `per_page`.

`per_page` is capped server-side; `sort` is validated against an allow-list.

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
