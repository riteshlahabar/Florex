<?php

declare(strict_types=1);

use Florex\Cart\Http\Controllers\Web\CartController;
use Florex\Cart\Http\Controllers\Web\WishlistController;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Http\Controllers\Web\CategoriesController;
use Florex\Catalog\Http\Controllers\Web\ProductController;
use Florex\Catalog\Http\Controllers\Web\QuestionController;
use Florex\Catalog\Http\Controllers\Web\ReportController;
use Florex\Catalog\Http\Controllers\Web\ReviewController;
use Florex\Catalog\Http\Controllers\Web\ShopController;
use Florex\Content\Http\Controllers\Web\AppLinksController;
use Florex\Content\Http\Controllers\Web\ContactController;
use Florex\Content\Http\Controllers\Web\FaqController;
use Florex\Content\Http\Controllers\Web\HomeController;
use Florex\Content\Http\Controllers\Web\PageController;
use Florex\Content\Http\Controllers\Web\SearchEngineController;
use Florex\Customers\Http\Controllers\Web\AccountController;
use Florex\Customers\Http\Controllers\Web\AccountDeletionController;
use Florex\Customers\Http\Controllers\Web\AddressController;
use Florex\Customers\Http\Controllers\Web\AvatarController;
use Florex\Customers\Http\Controllers\Web\LoginController;
use Florex\Customers\Http\Controllers\Web\ProfileController;
use Florex\Customers\Http\Controllers\Web\RegisterController;
use Florex\Notifications\Http\Controllers\Web\MarketingPreferenceController;
use Florex\Notifications\Http\Controllers\Web\UnsubscribeController;
use Florex\Offers\Http\Controllers\Web\OfferController;
use Florex\Orders\Http\Controllers\Web\CheckoutController;
use Florex\Orders\Http\Controllers\Web\CheckoutCouponController;
use Florex\Orders\Http\Controllers\Web\OrderController;
use Florex\Payments\Http\Controllers\Web\PaymentController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront routes
|--------------------------------------------------------------------------
|
| The customer-facing surface, mapped from the FLOREX.zip prototype in
| docs/04-storefront/pages.md. The API lives in routes/api/v1/ and both
| delegate to the same Actions, so the web and the app can never disagree
| about what is deliverable.
|
| A route is added here in the same change that creates its controller, so
| the application always boots.
|
*/

// ------------------------------------------------------------ search engines

Route::get('/sitemap.xml', [SearchEngineController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SearchEngineController::class, 'robots'])->name('robots');

// ------------------------------------------------------------------ shopping

Route::get('/', HomeController::class)->name('home');

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/search', [ShopController::class, 'search'])->name('search');
Route::get('/categories', CategoriesController::class)->name('categories');
Route::get('/category/{slug}', [ShopController::class, 'category'])->name('category');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product');

// Reviews land pending for moderation. The GET is the guest's "sign in to
// review" link: `auth` remembers it as the intended URL, so signing in returns
// to the form. The write is throttled like the API's, per customer.
Route::get('/product/{slug}/review', [ReviewController::class, 'create'])->middleware('auth')->name('product.review');
Route::post('/product/{slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth', 'throttle:review'])
    ->name('product.review.store');

// Questions work like reviews: nothing is public until staff publish it.
Route::get('/product/{slug}/question', [QuestionController::class, 'create'])->middleware('auth')->name('product.question');
Route::post('/product/{slug}/questions', [QuestionController::class, 'store'])
    ->middleware(['auth', 'throttle:question'])
    ->name('product.question.store');

Route::controller(ReportController::class)->middleware('auth')->prefix('/product/{slug}/report/{target}/{id}')
    ->where(['target' => ReportTarget::pattern(), 'id' => '[0-9]{1,18}'])
    ->group(function (): void {
        Route::get('/', 'create')->name('product.report');
        Route::post('/', 'store')->middleware('throttle:report')->name('product.report.store');
    });

Route::get('/offers', [OfferController::class, 'index'])->name('offers');
Route::get('/offers/{slug}', [OfferController::class, 'show'])->name('offer');

// -------------------------------------------------------------- order journey

// Approved customers only: every screen here shows prices.
Route::controller(CartController::class)->middleware(['auth', 'customer.approved'])->group(function (): void {
    Route::get('/cart', 'index')->name('cart');
    Route::post('/cart', 'store')->name('cart.store');
    Route::patch('/cart/{item}', 'update')->name('cart.update');
    Route::delete('/cart/{item}', 'destroy')->name('cart.destroy');
});

Route::get('/checkout', [CheckoutController::class, 'index'])->middleware(['auth', 'customer.approved'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware(['auth', 'customer.approved', 'throttle:checkout'])->name('checkout.store');
// Throttled like the API's: an unlimited coupon field is a way to enumerate live codes.
Route::post('/checkout/coupon', [CheckoutCouponController::class, 'store'])->middleware(['auth', 'customer.approved', 'throttle:coupon'])->name('checkout.coupon.store');
Route::post('/checkout/coupon/remove', [CheckoutCouponController::class, 'destroy'])->middleware(['auth', 'customer.approved'])->name('checkout.coupon.destroy');

Route::get('/order/{orderNumber}/success', [OrderController::class, 'success'])
    ->middleware('auth')
    ->name('order.success');

// What Razorpay Checkout gave the browser, posted by the Pay now panel.
Route::post('/payments/verify', [PaymentController::class, 'verify'])
    ->middleware(['auth', 'customer.approved', 'throttle:payment'])
    ->name('payments.verify');

// --------------------------------------------------------------------- auth

/*
 | One flow serves sign-in and sign-up: verify the mobile number, then collect
 | the details if the customer is new. There are no passwords - the number is
 | the identifier and the code FLOREX sends to it on WhatsApp is the only proof of
 | ownership. The prototype's email-and-password screens are deliberately not
 | carried over. See docs/00-overview/decisions.md D20.
 */
Route::middleware('guest')->controller(LoginController::class)->group(function (): void {
    Route::get('/login', 'create')->name('login');
    // Same limiter as the API exchange: 8 a minute per IP.
    Route::post('/login', 'store')->middleware('throttle:auth')->name('login.store');
    Route::get('/login/verify', 'verify')->name('login.verify');
    Route::post('/login/verify', 'confirm')->middleware('throttle:auth')->name('login.confirm');

    // Another code for the same number. Throttled like the first one, and the
    // per-number cooldown inside the Action refuses it again on top.
    Route::post('/login/resend', 'resend')->middleware('throttle:auth')->name('login.resend');

});

// Sign-up: the customer's details, then the same code screen as login.
Route::middleware('guest')->controller(RegisterController::class)->group(function (): void {
    Route::get('/register', 'create')->name('register');
    Route::post('/register', 'store')->middleware('throttle:auth')->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ------------------------------------------------------------------- account

Route::middleware('auth')->prefix('account')->name('account.')->group(function (): void {
    Route::get('/', AccountController::class)->name('dashboard');

    Route::controller(ProfileController::class)->group(function (): void {
        Route::get('/profile', 'edit')->name('profile');
        Route::patch('/profile', 'update')->name('profile.update');
    });

    Route::patch('/marketing', MarketingPreferenceController::class)->name('marketing.update');

    // Each call writes or deletes a file, so both are throttled per customer.
    Route::controller(AvatarController::class)->middleware('throttle:avatar')->group(function (): void {
        Route::post('/profile/photo', 'store')->name('profile.photo.store');
        Route::delete('/profile/photo', 'destroy')->name('profile.photo.destroy');
    });

    Route::controller(AddressController::class)->group(function (): void {
        Route::get('/addresses', 'index')->name('addresses');
        Route::post('/addresses', 'store')->name('addresses.store');
        Route::get('/addresses/{address}/edit', 'edit')->name('addresses.edit');
        Route::patch('/addresses/{address}', 'update')->name('addresses.update');
        Route::patch('/addresses/{address}/default', 'makeDefault')->name('addresses.default');
        Route::delete('/addresses/{address}', 'destroy')->name('addresses.destroy');
    });

    Route::controller(WishlistController::class)->group(function (): void {
        Route::get('/wishlist', 'index')->name('wishlist');
        Route::post('/wishlist', 'store')->name('wishlist.store');
        Route::delete('/wishlist/{product}', 'destroy')->name('wishlist.destroy');
        Route::post('/wishlist/{product}/cart', 'moveToCart')
            ->middleware('customer.approved')->whereNumber('product')->name('wishlist.cart');
    });

    Route::controller(OrderController::class)->group(function (): void {
        Route::get('/orders', 'index')->name('orders.index');
        Route::get('/orders/{orderNumber}', 'show')->name('orders.show');
        Route::post('/orders/{orderNumber}/cancel', 'cancel')->name('orders.cancel');
        Route::post('/orders/{orderNumber}/pay', 'pay')
            ->middleware(['customer.approved', 'throttle:payment'])
            ->name('orders.pay');
    });
});

/*
 | Deleting an account. Public, because the app stores link to it and check that
 | it opens; doing it needs a session and a code sent to the account's own number.
 */
Route::controller(AccountDeletionController::class)->prefix('delete-account')->group(function (): void {
    Route::get('/', 'show')->name('delete-account');

    Route::middleware('auth')->name('delete-account.')->group(function (): void {
        Route::get('/start', 'start')->name('start');
        Route::post('/code', 'sendCode')->middleware('throttle:auth')->name('code');
        Route::post('/', 'destroy')->middleware('throttle:auth')->name('destroy');
    });
});

// --------------------------------------------------------- information pages

Route::get('/faq', FaqController::class)->name('faq');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');

/*
 | A public form with no limiter is an open door to flooding the client's
 | inbox, so the write is throttled. The read is not.
 */
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('contact.store');

// What Android and iOS read before opening this site's links in the mobile app.
Route::controller(AppLinksController::class)->prefix('.well-known')->name('app-links.')->group(function (): void {
    Route::get('/assetlinks.json', 'android')->name('android');
    Route::get('/apple-app-site-association', 'ios')->name('ios');
});

/*
 | The way out in every marketing email. Signed, so no sign-in is needed, and
 | without the CSRF check: a mail program's own button posts here by itself.
 */
Route::controller(UnsubscribeController::class)->middleware('signed:relative')->group(function (): void {
    Route::get('/unsubscribe/{customer}', 'show')->whereNumber('customer')->name('marketing.unsubscribe');
    Route::post('/unsubscribe/{customer}', 'store')->whereNumber('customer')
        ->withoutMiddleware(PreventRequestForgery::class)
        ->name('marketing.unsubscribe.store');
});

/*
 | CMS catch-all. Resolves about, delivery, policies and anything else the
 | client adds later from the `pages` table, so a new information page needs
 | no code change. Registered last so it never shadows a real route above.
 |
 | "Above" is the limit of that protection, and it is not the whole story:
 | route files loaded *after* this one lose to it. routes/admin.php is loaded
 | from the `then:` callback in bootstrap/app.php, which runs after the web
 | file, so a bare `/admin` matched this route and 404'd as "no such page"
 | while `admin.home` sat unreachable behind it.
 |
 | So the reserved first segments are excluded here rather than left to
 | registration order. `{slug}` never matches a `/`, so only the exact
 | segment needs excluding - a sub-path like `/admin/dashboard` was never at
 | risk. A new top-level surface on its own route file belongs in this list.
 */
Route::get('/{slug}', PageController::class)
    ->name('page')
    ->where('slug', '(?!admin$)[a-z0-9-]+');
