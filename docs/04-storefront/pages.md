# Storefront Pages

All 23 prototype pages mapped to routes and views. Every page renders **dynamic**
content - no hardcoded copy - inside **the prototype page's own markup and class names**
([D16](../00-overview/decisions.md)).

**Since 28-12-2026:** `/shop` and `/category/{slug}` have a price filter for approved customers only (`min_price`,
`max_price` in rupees; ignored for everyone else). The product page shows labels, flower type, variety, grade,
quantity rule and the earliest delivery date; the quantity box and cart buttons follow the minimum and step.

### Deliberate deviations from the prototype

| Page | Deviation | Why |
|---|---|---|
| Order received | says "received, awaiting confirmation", never "confirmed" | business rule 5 |
| Login / verify | email + code only, no password or social sign-in | locked decision D4: emailed one-time code |
| Order received | asks for the payment, or says how the order ended, when it is not paid | an unpaid order is not thanked for |
| Checkout | the payment opens on the next page, after placing | the order and its stock are held first |
| Checkout | date/slot picker is the `CheckoutForm` Livewire component | slots must reflect live capacity |
| Home / footer | no newsletter or blog blocks | no requirement for either |

## Shopping

| Prototype | Route | Name | View |
|---|---|---|---|
| `index.html` | `/` | `home` | `storefront.home` |
| `pages/shop.html` | `/shop` | `shop` | `storefront.shop.index` |
| `pages/category.html` | `/categories` | `categories` | `storefront.shop.categories` |
| (category listing) | `/category/{slug}` | `category` | `storefront.shop.index` |
| `pages/search.html` | `/search` | `search` | `storefront.shop.search` |
| `pages/product-details.html` | `/product/{slug}` | `product` | `storefront.product.show` |
| `pages/offers.html` | `/offers` | `offers` | `storefront.offers.index` |
| `pages/offers.html` | `/offers/{slug}` | `offer` | `storefront.offers.show` |

## Order journey

| Prototype | Route | Name | View |
|---|---|---|---|
| `pages/cart.html` | `/cart` | `cart` | `storefront.cart.index` |
| `pages/checkout.html` | `/checkout` | `checkout` | `storefront.checkout.index` |
| `pages/order-success.html` | `/order/{orderNumber}/success` | `order.success` | `storefront.order.success` |

The success page must say **received, awaiting confirmation** - not confirmed. Business
rule 5.

## Account - auth required

| Prototype | Route | Name | View |
|---|---|---|---|
| `pages/dashboard.html` | `/account` | `account.dashboard` | `storefront.account.dashboard` |
| `pages/profile.html` | `/account/profile` | `account.profile` | `storefront.account.profile` |
| new | `/delete-account` (public, for the store listing) | `delete-account` | `storefront.delete-account` |
| `pages/addresses.html` | `/account/addresses` | `account.addresses` | `storefront.account.addresses` |
| new | `/account/addresses/{address}/edit` | `account.addresses.edit` | `storefront.account.address-edit` |
| `pages/wishlist.html` | `/account/wishlist` | `account.wishlist` | `storefront.account.wishlist` |
| `pages/my-orders.html` | `/account/orders` | `account.orders.index` | `storefront.account.orders.index` |
| `pages/order-details.html` | `/account/orders/{orderNumber}` | `account.orders.show` | `storefront.account.orders.show` |

Order routes use `order_number`, not `id` - it is what the customer sees, and it avoids
exposing a sequential key.

## Auth - redesigned

| Prototype | Route | Name | Note |
|---|---|---|---|
| `pages/login.html` | `/login` | `login` | **Redesigned** - phone entry, not email and password |
| `pages/register.html` | `/register` | `register` | **Redesigned** - merged into the OTP flow |
| new | `/login/verify` | `login.verify` | **New** - OTP entry screen, FLOREX styling |

One flow serves both sign-in and sign-up: verify the phone, and collect a name if the
customer is new. See [D4](../00-overview/decisions.md).

## Information - CMS pages

| Prototype | Route | Name | Source |
|---|---|---|---|
| `pages/about.html` | `/about` | `page` | `pages` table |
| `pages/contact.html` | `/contact` | `contact` | `pages` plus the enquiry form |
| `pages/faq.html` | `/faq` | `faq` | `faqs` table |
| `pages/delivery.html` | `/delivery` | `page` | `pages` table |
| `pages/policies.html` | `/policies` | `page` | `pages` table |

Information pages resolve through one `/{slug}` catch-all route backed by `pages`, so the
client can add a page without a code change. They therefore share one route name, `page`,
rather than having one each — `route('page', 'about')`.

**The slug is data, not code.** The seeded pages are `about`, `contact`, `delivery` and
`policies`, so the delivery page is at `/delivery`; an earlier draft of this table said
`/delivery-information`, which never existed. If the client renames a slug the URL moves
with it, which is the intended behaviour — so nothing should hardcode these paths. Links
to them belong in the admin-managed menus, and that is where they are.

### `/categories` - Flower Categories

The prototype's `category.html` is a category **index**: a card per category, each linking
into that category's products. An earlier revision of this doc said the prototype had no
such page and pointed the seeded "Categories" menu items at `/shop`; that was wrong.
**Fixed 05-12-2026**: `/categories` (`CategoriesController`, `ListCategoriesAction`) renders
the prototype markup, and `ContentMenusSeeder` points both "Categories" items at it. On an
existing database re-run `php artisan db:seed --class=ContentMenusSeeder`, or edit the two
menu items in admin.

`StorefrontLinkCrawlTest` signs in, starts from the home page and **requests every link**
it finds on the seeded storefront, asserting each answers 200 or a redirect. Matching
hrefs against the route table is not enough: `/categories` once matched the `/{slug}`
catch-all and still 404'd.

## Dropped

| Prototype | Why |
|---|---|
| `pages/all-pages.html` | Prototype navigation index |
| `pages/approval-status.html` | The approval workflow was removed |
| `pages/register.html` | `/register` redirects to `/login`: one phone-OTP flow signs in and signs up |
| Prototype header mega-menu | It listed every demo page (Checkout, Order Confirmation, Registration...). The header uses the admin-managed menu instead |

### Product page review form

`#write-review` sits at the end of the `product-reviews` block (`<x-product.review-form>`,
class `Catalog\View\Components\ReviewForm`). Guests get a sign-in link to
`GET /product/{slug}/review` (`product.review`, `auth`), which sends them back to the form
after signing in. A customer who already reviewed sees the moderation state instead of the
form. The prototype has no review form, so its markup is new: `review-write`, `star-input`
(five radio buttons, required), styled in `page-extensions.css`. Every word is a `reviews.*`
setting (`Catalog\Support\ReviewCopy`). A delivered order's items on `/account/orders/{n}`
link to it, or show "Reviewed".

### Product page questions and reports

`<x-product.questions>` (class `Catalog\View\Components\ProductQuestions`) follows the reviews:
published questions with FLOREX's answer, five a page (`?questions_page=`), and the form
`#ask-question`. Guests get `GET /product/{slug}/question` (`product.question`, `auth`), which brings
them back to the form. "Report" beside each review, question and answer opens
`GET /product/{slug}/report/{target}/{id}` (`product.report`, `auth`), a page with a reason and details;
it is not shown on the customer's own words. The markup is new (the prototype has none); styles are in
`page-extensions.css`. Every word is a `questions.*` setting (`Catalog\Support\QuestionCopy`).

## Write routes

The pages above are the GET surface. These are the writes, each backed by a Form Request
under `Http/Requests/Web/` with per-field messages.

| Route | Name | Form Request |
|---|---|---|
| `POST /cart` | `cart.store` | `AddToCartRequest` |
| `PATCH /cart/{item}` | `cart.update` | `UpdateCartItemRequest` |
| `DELETE /cart/{item}` | `cart.destroy` | — |
| `POST /login` | `login.store` | `SendOtpRequest` |
| `POST /login/verify` | `login.confirm` | `VerifyOtpRequest` |
| `POST /logout` | `logout` | — |
| `PATCH /account/profile` | `account.profile.update` | `UpdateProfileRequest` |
| `PATCH /account/marketing` (offers yes / no) | `account.marketing.update` | `UpdatePreferencesRequest` |
| `GET`, `POST /unsubscribe/{customer}`, signed link from a marketing email | `marketing.unsubscribe`, `.store` | — |
| `POST /delete-account/code` | `delete-account.code` | — |
| `POST /delete-account` | `delete-account.destroy` | `DeleteAccountRequest` |
| `POST /account/addresses` | `account.addresses.store` | `AddressRequest` |
| `GET /account/addresses/{address}/edit` | `account.addresses.edit` | — |
| `PATCH /account/addresses/{address}` | `account.addresses.update` | `AddressRequest` |
| `PATCH /account/addresses/{address}/default` | `account.addresses.default` | — |
| `DELETE /account/addresses/{address}` | `account.addresses.destroy` | — |
| `POST /account/wishlist` | `account.wishlist.store` | `WishlistRequest` |
| `DELETE /account/wishlist/{product}` | `account.wishlist.destroy` | — |
| `POST /account/wishlist/{product}/cart` | `account.wishlist.cart` | — (`customer.approved`; moves it to the cart) |
| `POST /account/orders/{orderNumber}/cancel` | `account.orders.cancel` | — |
| `POST /account/orders/{orderNumber}/pay` | `account.orders.pay` | — (throttled `payment`; JSON for the script, a redirect without it) |
| `POST /payments/verify` | `payments.verify` | `VerifyPaymentRequest`, shared with the API (throttled `payment`) |
| `POST /checkout` | `checkout.store` | `PlaceWebOrderRequest` (throttled `checkout`) |
| `POST /product/{slug}/reviews` | `product.review.store` | `StoreReviewRequest` (extends the API's `SubmitReviewRequest`; throttled `review`) |
| `POST /product/{slug}/questions` | `product.question.store` | `StoreQuestionRequest` (extends the API's `AskQuestionRequest`; throttled `question`) |
| `POST /product/{slug}/report/{target}/{id}` | `product.report.store` | `ReportContentRequest`, shared with the API (throttled `report`) |
| `POST /contact` | `contact.store` | `ContactRequest` (throttled `6,1`) |
| `POST /checkout/coupon` | `checkout.coupon.store` | `CheckoutCouponRequest` (throttled `coupon`) |
| `POST /checkout/coupon/remove` | `checkout.coupon.destroy` | — |

`POST /checkout` places an unpaid order and sends the customer to `order.success`, where
`public/js/razorpay-checkout.js` opens Razorpay once. `OrderPaymentPrompt` words both order pages
while an order is unpaid, expired or cancelled.

### Search engines and analytics

`/sitemap.xml` (`sitemap`) and `/robots.txt` (`robots`) are routes. The layout prints the canonical
address, the social tags and the analytics block on every page; a page passes `:share-image`,
`share-type`, `:noindex` and `:events`. A new page about one visitor goes in `PrivatePages::ROUTES`.
See [google.md](../06-integrations/google.md).

### Reserved first segments

The `/{slug}` catch-all excludes `admin` in its `where` constraint. "Registered last so it
never shadows a real route" protects routes *above* it in the same file — route files
loaded **after** `routes/web.php` lose to it instead. `routes/admin.php` is loaded from the
`then:` callback in `bootstrap/app.php`, so `/admin` resolved to the CMS page controller and
404'd as "no such page" with `admin.home` unreachable behind it. A new top-level surface on
its own route file has to be added to that exclusion.

## Form pages and validation

`/checkout`, `/contact`, `/account/profile`, `/account/addresses`, `/login` all follow the
standard: red asterisk on required fields, per-field messages, and scroll-to-and-highlight
the first invalid field with its message inline.

The inline message carries `id="{field}-error"` and the control points at it with
`aria-describedby`, so a screen reader reads the message rather than only announcing
"invalid". All three control components — `x-form.input`, `x-form.select`,
`x-form.textarea` — build that attribute from the same shape; it is asserted in
`FormStandardRenderingTest`.

**Editing an address is its own screen**, not a form inside the address book. `old()` and
the error bag are per request, not per form, so a failed submit on a book holding three
addresses would repopulate all three forms with the values that failed and mark the same
field invalid in each. A separate screen needs no named error bags to avoid that.

`AddressRequest::addressAttributes()` leaves an **absent field absent** rather than
defaulting it. An unchecked checkbox sends nothing, and `UpdateAddressAction` writes
whatever it is handed — so defaulting `is_default` to `false` meant editing the default
address demoted it, leaving the customer with no default at all. It also diverged from the
API's `StoreAddressRequest`, which has always used `array_intersect_key`, so the same edit
behaved differently on the two clients. Both now intersect: omitted means unchanged.
Promoting an address is `SetDefaultAddressAction`'s job; demoting one happens by promoting
another, in the same transaction.

The edit screen therefore shows the default address a statement rather than a checkbox —
there is nothing for the control to do. Guarded by
`AddressScopingTest::test_editing_the_default_address_leaves_it_the_default`, which posts
the payload **scraped out of the rendered page** rather than hand-writing one: a
hand-written payload carrying `is_default => 1` passes whatever the form actually renders.

## Tests

`tests/Feature/Storefront/` — see [components.md](components.md) for the component
breakdown.

| File | Subject |
|---|---|
| `StorefrontTestCase` | Base: `withoutVite()`, `signIn()`, `setSettings()`, `seedStorefront()` |
| `RouteSmokeTest` | Every GET route against the seeded install, guest redirects, plus the completeness guard |
| `RouteResolutionTest` | Which route claims a URL, and what counts as missing: catch-all ordering, reserved segments, 404s |
| `AddressScopingTest` | IDOR on `/account/addresses/{address}` — every verb |
| `OrderScopingTest` | IDOR on `/account/orders/{orderNumber}` and `/order/{n}/success` |
| `CartItemScopingTest` | IDOR on `/cart/{item}` — guest-token and user-id ownership |
| `WishlistScopingTest` | Scoping on `/account/wishlist/{product}` |
| `FormValidationMessagesTest` | Exact per-field wording for all eight Form Requests |
| `FormStandardRenderingTest` | The red asterisk, the inline message, `data-invalid`, the error summary, the aria association |
| `FormRequestAccessorNamesTest` | No accessor silently overrides an inherited Request method |
| `FlashMessagesAreSeenTest` | Every write confirmation reaches the page the customer lands on |
| `EveryWriteRouteIsReachableTest` | Every write route is pointed at by a form in a view |
| `CartJourneyTest` | The order journey driven through the rendered forms, not by posting |
| `BrowserShapedPayloadsTest` | Writes driven with the string types a browser actually sends |
| `RenderedFormsMatchTheirRoutesTest` | Every rendered form resolves to its route on the verb it submits |
| `OrderSuccessIsNotConfirmationTest` | Business rule 5 on the order-received page |
| `ApprovedReviewsRenderTest` | The review branches of the product page and home testimonials |
| `ReviewFormTest` | The product page review form: states, validation, pending, duplicate, verified, CSRF/auth |
| `OrderReviewLinkTest` | "Write a review" / "Reviewed" on a delivered order's items only |
| `DateDisplayConventionTest` | `dd-mm-yyyy`, `dd-mm-yyyy HH:mm`, and the IST wall clock the customer booked |
| `CheckoutPageTest` | The checkout screen composing: cart lines, notices, payment methods, address book |
| `CheckoutDeliveryChargeTest` | What delivery charge is quoted, and against which address |
| `CheckoutDeliveryDatesTest` | Business rule 1 as rendered: lead time, advance window, blackouts, no-slot |

Two conventions worth keeping:

- **Vite is off** in `StorefrontTestCase`. `/public/build` is gitignored, so a checkout
  that has not run `npm run build` would fail every view test on a missing manifest — a
  failure about bundling rather than about the route under test.
- **Only `RouteSmokeTest` seeds.** Its subject *is* the seeded install. Every other suite
  states the rows it needs, so a changed seed value cannot quietly change what a test
  proves — and the rule-5 tests use sentinel setting values for exactly that reason, since
  the copy they assert on is admin-editable.
