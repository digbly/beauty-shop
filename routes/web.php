<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProductController;
use Digbly\Core\Admin\Http\Controllers\Web\SitemapController;
use Digbly\Core\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Front-end Routes
|--------------------------------------------------------------------------
|
| In `prefix` mode every language except the default is served under its
| locale segment (e.g. /vi/posts/hello); the default language stays at the
| root. In every other mode the un-prefixed routes are the only ones used.
|
| SetLocale only reads the locale segment after a route has matched, so the
| `{locale}` prefix is still required for the prefixed routes to match.
|
*/

$frontendRoutes = function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/search', [HomeController::class, 'search'])->name('search');

    Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/posts/{slug}', [PostController::class, 'show'])->name('posts.show');

    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
        ->name('comments.store')
        ->middleware('throttle:20,1');

    Route::post('/contact', [ContactController::class, 'store'])
        ->name('contact.store')
        ->middleware('throttle:5,1');

    // Storefront: products, categories, cart, checkout and orders.
    Route::get('/collections/all', [CollectionController::class, 'all'])->name('collections.all');
    Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
    Route::post('/products/{product}/reviews', [ProductController::class, 'submitReview'])
        ->name('products.reviews.store')
        ->middleware('throttle:10,1');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'add'])->name('cart.items.store');
    Route::patch('/cart/items/{variant}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{variant}', [CartController::class, 'remove'])->name('cart.items.destroy');
    Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.store');
    Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.destroy');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders/{number}', [CheckoutController::class, 'success'])->name('orders.show');

    // Static pages resolve last so they never shadow the reserved routes above.
    Route::get('/{slug}', [PageController::class, 'show'])->name('pages.show');
};

// Storefront auth screens shared by the locale-prefixed and default routes.
// Registered before the frontend routes so auth paths never fall into the page
// slug catch-all. The unprefixed routes replace the core auth screens in the
// route collection so EN visitors see the Mornbloom layout too.
$authRoutes = function (): void {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login', [LoginController::class, 'show'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])
            ->middleware('throttle:login')
            ->name('login.attempt');

        Route::get('/register', [RegisterController::class, 'show'])->name('register');
        Route::post('/register', [RegisterController::class, 'store'])
            ->middleware('throttle:auth')
            ->name('register.store');

        Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
        Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
            ->middleware('throttle:auth')
            ->name('password.email');
    });
};

// Locale-prefixed sitemap endpoints mirroring the core routes. The unprefixed
// sitemap.xml is registered by the core; without these, /vi/sitemap.xml falls
// through to the page catch-all and returns 404.
$sitemapRoutes = function (): void {
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.xml');
    Route::get('/sitemap/{page}.xml', [SitemapController::class, 'pages'])
        ->name('sitemap.pages')
        ->where('page', '[a-z0-9\-]+');
    Route::get('/sitemap/{provider}/page-{page}.xml', [SitemapController::class, 'provider'])
        ->name('sitemap.provider')
        ->where('provider', '[a-z0-9\-]+')
        ->where('page', '[0-9]+');
};

Route::prefix('{locale}')
    ->where(['locale' => '[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?'])
    ->middleware(SetLocale::class)
    ->name('frontend.locale.')
    ->group($sitemapRoutes);

// Locale-prefixed storefront auth screens and their form posts.
Route::prefix('{locale}')
    ->where(['locale' => '[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?'])
    ->middleware(SetLocale::class)
    ->name('frontend.locale.')
    ->group($authRoutes);

// Default-language storefront auth screens, overriding the core auth views.
Route::middleware(SetLocale::class)->group($authRoutes);

// Locale-prefixed routes are registered first so a two-letter page slug can
// never shadow a language segment.
Route::prefix('{locale}')
    ->where(['locale' => '[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?'])
    ->middleware(SetLocale::class)
    ->name('frontend.locale.')
    ->group($frontendRoutes);

Route::middleware(SetLocale::class)
    ->name('frontend.')
    ->group($frontendRoutes);
