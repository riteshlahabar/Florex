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
`Category` limits the listing to that category's products.

Filters arrive as `Catalog\Data\ProductFilters` - a typed DTO rather than an array, so
the storefront, the API and the repository cannot disagree about its shape.
`ProductFilters::fromRequest()` normalises untrusted input: unknown sorts fall back,
colour ids are coerced to ints, a blank search term becomes null.

Sort is `Catalog\Enums\ProductSort` - `featured`, `newest`, `name-asc`, `name-desc`,
`price-low`, `price-high`. `ProductSort::named()` also reads the older `name_asc`, `name_desc`,
`price_asc`, `price_desc`, which saved `shop.sort_options` rows and old links still carry, so no
saved value has to change. The shop offers the price sorts to approved customers only; for
anyone else a price sort in the address or the API falls back to `featured`. It is an enum rather than a request string so no column name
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
`Catalog\Data\ProductDetailData`. It also carries `displayVariant` (from
`GetDisplayVariantAction`) and `variantPrices` (a `DisplayPrice` per active variant, keyed
by id), which the web controller passes to the product page so the view calls no Action:
the `<template data-price-for>` blocks read by `variant-price.js` are built from them.
The product is loaded with `variants.images`; `components/product/gallery` renders each
variant's gallery (`ProductGallery::forVariant`) into a `<template data-gallery-for>`, which
`variant-gallery.js` swaps in when a variant is chosen (the product's gallery when it has
no photos). No image URL is built in JS.

Returns **null** for a missing or inactive product rather than throwing - the caller
decides whether that is a 404 page or an error envelope.

### `GetDisplayVariantAction`
`handle(Product $product): ?ProductVariant`

Which variant a product quotes: the **default** active variant, else the **cheapest**
active one (lowest id on a tie); null with no active variant. Uses the eager-loaded
`variants` when present, so a grid issues no query per card; otherwise
`ProductVariantRepository::activeForProduct()`.

### `GetDisplayPriceAction`
`handle(Product $product): ?DisplayPrice`

The headline price and floored discount of the variant `GetDisplayVariantAction` picks.
Shared by the storefront, the admin products table and the API Resources. In Blade it is
reached only through the class component `Catalog\View\Components\DisplayPrice`
(`<x-product.display-price :product layout="headline|text|admin" />`), which gets the
Action injected through its constructor - no view calls `app(...)`.

### `ListCategoriesAction`
`handle(): Collection` - the active menu categories, one flat level, cached
(`CategoryRepository::menu()`). The API still sends `children: []` on each category, because
the app reads that key.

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
Slug (derived, see `DerivesSlug`) and SKU are unique, requires **at least one variant**, enforces exactly
one default variant, and syncs colours and related products in one transaction.

### `ReorderGalleryAction`
Persists `sort_order` for `product_images`.

### `GetOwnReviewStatusesAction` / `ListReviewedProductIdsAction`
`GetOwnReviewStatusesAction::handle(int $userId, array $productIds): array<int, ReviewStatus>` -
the customer's own reviews of those products, any status (product page form state, order
details links, API `my_review_status`). `ListReviewedProductIdsAction::handle(int $userId)` -
every product the customer reviewed (API order items' `is_reviewed`, read once a request by
`Orders\Support\ReviewedProducts`). Both read through `ReviewRepository` and only ever for
the author.

The website's review form (`Web\ReviewController`) and the API both call
`SubmitReviewAction`.

### `ModerateReviewAction`
Approve or reject. On approval, recalculates `rating_avg` and `rating_count` on the
product. On rejection, records the moderator.

### `ImportProductsAction` / `ExportProductsAction`
CSV / XLSX / XLS per the global standard. Import validates every row, reports per-row
errors, and writes nothing on a failed batch.

The `Price (INR)`, `MRP (INR)` and `In stock` columns are the **displayed variant's**,
and are read-only: they are exported so a sheet round-trips, and ignored on import
because a product row cannot say which variant a number belongs to. All three are edited
on the product's variants screen.

### `SaveProductVariantAction`
`handle(Product $product, ?ProductVariant $variant, array $attributes): ProductVariant`

Adds or edits a variant. Enforces **at most one default variant** per product in the same
transaction (two defaults mean `GetDisplayPriceAction` quotes a price that depends on
load order), and asks `FlagLowStockAction` whether the stock the admin just typed crossed
the low-stock level. `unit` (a `VariantUnit` key) is one of the attributes it saves.

A changed price, MRP or stock goes in the change log through `RecordVariantFiguresAction` (D25);
`SaveProductWithVariantsAction` locks the product's variants first, so the old number is the true one.
A new variant's stock is its `opening` movement, a changed one is `adjusted`; a changed count below what is
reserved is refused. `DeleteProductAction` logs the prices and stock that went with the product, in both places.

### `SetDisplayVariantSellingAction`
`handle(Product $product, array $attributes): void`

The products sheet's Unit, Min quantity, Quantity step and Stems per pack columns: set on the variant
`GetDisplayVariantAction` picks (the one the sheet's price describes), through
`SaveProductVariantAction`. A product with no active variant is left alone.

### `ArchiveProductAction`, `RestoreProductAction`, `DuplicateProductAction` (28-12-2026)

Archive hides a product from the shop and the admin list, and is always possible. Restore brings it back **off
sale**. Duplicate makes a copy that is off sale, with stock 0, its own name, address and SKUs, no SEO texts and
not featured; photos share the same files.

### `GetDeliveryLimitsAction` (28-12-2026)

The products' lead time and dates as `Delivery\Data\DeliveryLimits`, for variants in a cart or order, or a product.

### `SyncVariantPhotosAction`
`handle(ProductVariant $variant, ?array $keepIds, array $uploads): void`

A variant's photos after a save, called by `SaveProductVariantAction` (whose `handle()` now
takes `?array $keepPhotoIds = null, array $newPhotos = []` instead of one image). `$keepIds`
null leaves the saved photos alone (uploads go after them); a list keeps exactly those, in
that order, and removes the rest. Ids of another variant's photos are ignored
(`ProductVariantImageRepository` scopes every query to the variant). **At most 5**: more
throws `TooManyVariantPhotosException` (`TOO_MANY_VARIANT_PHOTOS`) before any file is stored.
Uploads go through `ImageStore` (2 MB, JPG/PNG/WebP, hashed names); removed files are deleted
after the commit and only when unused. `ProductRequest` checks the same limit first, per row,
with "A variant can have at most 5 photos." on `variants.k.image_files`.

### `FlagLowStockAction`
`handle(ProductVariant $variant, int $before, int $after): void`

The single judge of whether a stock change is worth telling operations about, asked by
both places stock moves - an admin edit and an order confirmation - so the threshold is
read and the crossing judged the same way for both.

Fires `Catalog\Events\VariantStockLow` (after commit) only on a **downward crossing**:
`before > threshold && after <= threshold`. Being low is not news; *becoming* low is.
Without that, every order for a popular flower would mail operations again. A variant
created already low says nothing either, because its `before` is 0 - the admin typed
that number a second ago.

The threshold is the `catalog.low_stock_threshold` setting (seeded at `5`).

### `MoveStockAction`
`handle(array $changes, ?string $orderNumber = null): void` - a list of `Data\StockChange`

**The one place `stock` and `reserved_stock` are written** (D27). Saves the new figures and adds one
`stock_movements` row per changed variant, in one insert. The caller has locked the rows in id order; this
locks nothing more, so placing an order costs one extra insert. Staff changes carry the signed-in admin, order
changes the order number. Never write those two columns anywhere else.

### `AdjustVariantStockAction`
`handle(int $variantId, StockAdjustment $adjustment, int $quantity, string $reason, ?string $remarks): ProductVariant`

The stock page's form. Works on the locked count, refuses to go below what is reserved or above 1,000,000,
writes the movement and the change log, and asks `FlagLowStockAction`.

### `DeductVariantStockAction`
`handle(array $quantities, ?string $orderNumber = null): void` - a plain `variantId => quantity` map

Takes sold quantities off variant stock, called from `Orders\Actions\ConfirmOrderAction`
inside its transaction. **Only on confirmation**: rule 5 means placing an order spends no
stock and rejecting one spends none either.

Takes a map rather than an `Order` so Catalog does not have to know what an order is -
Orders already depends on Catalog and the arrow must not point both ways. Rows are locked
in id order before they are read, so two admins confirming new orders on the
same flower cannot have the second write restore the stock the first one spent. Floored
at zero, because stock does not gate selling and a variant can be sold past what was
recorded.

## Rule reminder

No Action in this module may read or write delivery, cart or order tables directly.

### `ReserveVariantStockAction` / `ReleaseVariantStockAction` / `RestockVariantAction`
`handle(array $quantities, ?string $orderNumber = null): void`

Reserve holds stock at placement (refusing more than is available), release gives an
unconfirmed order's hold back, restock returns deducted stock. Like
`DeductVariantStockAction`, all lock their rows through
`ProductVariantRepository::lockForUpdate()` (id order, inside the caller's transaction)
rather than querying the model themselves. None of the four writes to the change log; each adds a
movement (`reserved`, `sold`, `released`, `restocked`).

## One definition of "in stock"

`ProductVariant::availableStock()` (stock minus `reserved_stock`, floored at 0) and
`ProductVariant::isInStock()` are the only PHP definition, used by the cart Actions, the
cart and product Resources, the stock Actions and the storefront views.
`FiltersSellable::whereHasVariantInStock()` is its SQL twin; change both together.

`Support\StockLevels` turns it into in stock, low stock or out of stock, for the admin, the shop and the API.
Low is `catalog.low_stock_threshold` or fewer **available**; a product is low only when its best variant is.
The staff alert (`FlagLowStockAction`) still looks at units on hand. SQL twin: `StockAdminRepository`.

## One definition of "sellable"

`Repositories\Concerns\FiltersSellable` holds the single definition of a buyable item -
an **active variant of an active product** - as a reusable query constraint.

It is shared rather than re-written per query because the shop listing, the product page,
the category counts, the API and the cart must never disagree about whether something can
be bought. A mismatch there shows a customer a product they cannot add to the cart.

`ProductVariantRepository::findSellable()` / `findSellableMany()` - which Cart and Orders
use - apply the same rule.

## `CountPendingReviewsAction`

How many reviews wait for moderation; read by the admin dashboard and sidebar badge.

## Picker Actions (`SearchPickerCategoriesAction`, `FindPickerCategoriesAction`, `SearchPickerProductsAction`, `FindPickerProductsAction`)

The shared `CatalogPicker` Livewire component (offer form, homepage product carousel) reads Catalog only through
these four. Search returns at most the limit given; find returns the rows for the ids
given, in that order, dropping unknown ids. Active and inactive rows alike.

## Questions and reports

| Action | What it does |
|---|---|
| `AskQuestionAction` | Any signed-in customer; the question waits for staff |
| `ListApprovedQuestionsAction` | Published questions, newest first |
| `AnswerQuestionAction` | Saves, changes or (null) removes the answer; may publish in the same step |
| `PublishQuestionAction` / `RejectQuestionAction` | On and off the shop |
| `FindReportableContentAction` | The public review, question or answer, or null: hidden, another product's, or the customer's own |
| `ReportContentAction` | One report per customer and item; else `AlreadyReportedException` |
| `ResolveReportAction` | Take down or keep; closes every open report about the item |
| `CountPendingQuestionsAction`, `CountOpenReportsAction` | Sidebar badges |
| `ListSitemapItemsAction` | Slug and last change of every active category and product, for Content's sitemap |

`Support\PublicAuthor` names a customer as first name and last initial (questions, and reviews in the API).
