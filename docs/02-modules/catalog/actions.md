# Catalog - Actions

**Built in phase 1:** `ListProductsAction`, `GetProductDetailAction`,
`ListCategoriesAction`, `GetRelatedProductsAction`, `ListApprovedReviewsAction`,
`FindProductAction`, `ListColoursAction` and `SubmitReviewAction`, with
`ProductRepository`, `CategoryRepository`, `ColourRepository` and `ReviewRepository`
behind them. Everything under *Admin-facing* below is phase 4.

## Customer-facing

### `ListProductsAction`
`handle(ProductFilters $filters, ?Category $category = null): LengthAwarePaginator`

One listing use case behind `/shop`, `/category/{slug}` **and** `/search`, so the three
screens cannot drift apart in what they treat as visible or in how they sort. Passing a
`Category` expands it to its descendants, so a parent category page shows its children's
products rather than looking empty.

Filters arrive as `Catalog\Data\ProductFilters` - a typed DTO rather than an array, so
the storefront, the API and the repository cannot disagree about its shape.
`ProductFilters::fromRequest()` normalises untrusted input: unknown sorts fall back,
colour ids are coerced to ints, a blank search term becomes null.

Sort is `Catalog\Enums\ProductSort` - `featured`, `newest`, `name-asc`, `name-desc`,
`price-low`, `price-high`. It is an enum rather than a request string so no column name
can arrive from the query string. Price sorting resolves through a sub-select on the
**lowest sellable variant price**, in SQL, because a PHP sort applied after pagination
returns the wrong rows.

> `SearchProductsAction` from the original plan was **not** built as a separate class.
> Search is a filter, not a different query: it goes through this Action via
> `$filters->forSearch($term)`. One query, three screens.

### `GetProductDetailAction`
`handle(string $slug, int $reviewsPerPage = 10): ?ProductDetailData`

Loads the product with gallery, active variants ordered, colours, related products,
approved reviews and the per-star rating breakdown, assembled into
`Catalog\Data\ProductDetailData`.

Returns **null** for a missing or inactive product rather than throwing - the caller
decides whether that is a 404 page or an error envelope.

### `ListCategoriesAction`
`handle(): Collection` - the active menu tree with children, cached.

### `GetRelatedProductsAction`
`handle(Product $product, int $limit = 4): Collection` - admin-curated related products
first in their pivot order, topped up from the same category so the block is never half
empty.

### `ListApprovedReviewsAction`
`handle(Product $product, int $perPage = 10): LengthAwarePaginator`

Only approved reviews ever leave `ReviewRepository`; the moderation filter lives there
rather than in each caller, so no caller can accidentally publish a pending review.

### `FindProductAction`
`handle(string $slug): ?Product`

A slug to Product read with **nothing eager-loaded**, for callers that need the record
rather than the whole product page - the related and reviews endpoints, and review
submission. `GetProductDetailAction` would run the reviews pagination, the rating
breakdown and a related query to answer this and then throw all three away.

Null for missing or inactive, like every other lookup here.

### `ListColoursAction`
`handle(): Collection<Colour>`

The colour filter list, cached. A pass-through today, deliberately: the layering is only
worth anything if it holds for the boring cases too, and the day colours need an
availability rule it lands here once instead of in two controllers.

### `SubmitReviewAction`
`handle(Product $product, User $user, int $rating, ?string $body = null): Review`

Three rules, all enforced in the Action rather than a controller:

1. The review is created **`pending`**. It is never visible until a moderator approves
   it, so this cannot be used to publish text on the storefront.
2. **`is_verified` is decided by the server** - whether the customer actually received
   the product in a *delivered* order - never from anything the client sent. Having paid
   is not enough; the flowers have to have arrived. The earning order is recorded on
   `reviews.order_id`.
3. **One review per customer per product**, enforced here *and* by a unique index on
   `(product_id, user_id)`, so a double submit cannot slip through between the check and
   the insert. The race loser gets the same refusal it would have got a moment earlier.

Throws `ReviewAlreadySubmittedException` (`REVIEW_ALREADY_SUBMITTED`) and
`InvalidReviewRatingException` (`INVALID_REVIEW_RATING`, field `rating`) - the rating is
re-checked against 1-5 here because the column is an unsigned tiny integer and a stored
0 or 9 would skew the product average.

`rating_avg` and `rating_count` on the product are deliberately **not** touched: a
pending review must not move the public average. That recalculation belongs to
moderation, in phase 4.

After create it dispatches `Catalog\Events\ReviewSubmitted` (after commit), which
Notifications turns into the `admin.review.pending` alert.

> `Review`'s `$fillable` was tightened to `product_id`, `user_id`, `order_id`, `rating`,
> `body`. `is_verified`, `status`, `approved_at` and `approved_by` are server-decided, so
> a client payload must never reach them - a client that could set `status` would publish
> its own review, and one that could set `is_verified` would award itself the verified
> badge. `ReviewRepository::create()` writes them explicitly.

#### Where the verified check comes from

Reviews live in Catalog, but "did this customer receive this product" is an Orders
question - and Orders already depends on Catalog, because placement re-prices through
`ProductVariantRepository`. Having Catalog reach back into Orders would make that a
cycle.

So it is **inverted**: `Catalog\Contracts\VerifiesPurchase` declares the one question
Catalog needs answered, `Orders\Services\OrderPurchaseVerifier` implements it over
`OrderRepository::deliveredOrderIdContainingProduct()`, and `OrdersServiceProvider`
binds the two. Catalog still knows nothing about orders, and the module dependency stays
one-way.

## Admin-facing

### `CreateProductAction` / `UpdateProductAction`
Validates slug and SKU uniqueness, requires **at least one variant**, enforces exactly
one default variant, and syncs colours and related products in one transaction.

### `ReorderGalleryAction`
Persists `sort_order` for `product_images`.

### `ModerateReviewAction`
Approve or reject. On approval, recalculates `rating_avg` and `rating_count` on the
product. On rejection, records the moderator.

### `ImportProductsAction` / `ExportProductsAction`
CSV / XLSX / XLS per the global standard. Import validates every row, reports per-row
errors, and writes nothing on a failed batch.

## Rule reminder

No Action in this module may read or write delivery, cart or order tables directly.

## One definition of "sellable"

`Repositories\Concerns\FiltersSellable` holds the single definition of a buyable item -
an **active variant of an active product** - as a reusable query constraint.

It is shared rather than re-written per query because the shop listing, the product page,
the category counts, the API and the cart must never disagree about whether something can
be bought. A mismatch there shows a customer a product they cannot add to the cart.

`ProductVariantRepository::findSellable()` / `findSellableMany()` - which Cart and Orders
use - apply the same rule.
