<?php

use App\Http\Controllers\APIAddressController;
use App\Http\Controllers\APIAuthController;
use App\Http\Controllers\APIBannerController;
use App\Http\Controllers\APIBrandController;
use App\Http\Controllers\APICategoryController;
use App\Http\Controllers\APIOrderController;
use App\Http\Controllers\APIProductController;
use App\Http\Controllers\APIProductReviewController;
use App\Http\Controllers\APIPromoBannerController;
use App\Http\Controllers\APISettingsController;
use App\Http\Controllers\APIUploadController;
use App\Http\Controllers\APIUserController;
use App\Http\Controllers\FcmTestController;
use App\Http\Controllers\APIChatController;
use App\Http\Controllers\APIBankAccountController;
use App\Http\Controllers\APICreditController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrivacyPolicyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Controllers\CsrfCookieController;


// ══════════════════════════════════════════════════════════════════════════════
//  AUTHENTICATION ROUTES (public)
// ══════════════════════════════════════════════════════════════════════════════

Route::post('/register',        [APIAuthController::class, 'register'])->name('auth.register');
Route::post('/login',           [APIAuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');
Route::post('/social-login',    [APIAuthController::class, 'socialLogin'])->middleware('throttle:10,1')->name('auth.social');
Route::post('/password/email',  [APIAuthController::class, 'sendPasswordResetEmail'])->middleware('throttle:6,1')->name('password.email');
Route::post('/password/reset',  [APIAuthController::class, 'resetPassword'])->name('password.reset');
Route::get('/email/verify/{id}/{hash}', [APIAuthController::class, 'verifyEmail'])->middleware(['throttle:6,1'])->name('verification.verify');

// ══════════════════════════════════════════════════════════════════════════════
//  PUBLIC ROUTES
// ══════════════════════════════════════════════════════════════════════════════

// Categories & Brands
Route::get('/categories',                          [APICategoryController::class, 'index'])->name('categories.index');
Route::get('/brands',                              [APIBrandController::class, 'index'])->name('brands.index');
Route::get('/brands/{id}',                         [APIBrandController::class, 'show'])->name('brands.show');
Route::get('/brands/isFeatured',                   [APIBrandController::class, 'featured'])->name('brands.featured');
Route::get('/brands/category/{categoryId}',        [APIBrandController::class, 'getbrandsForCategory'])->name('brands.category');
Route::get('promo-banners',                        [APIPromoBannerController::class, 'index']);
Route::get('promo-banners', [APIPromoBannerController::class, 'index']);
Route::post('promo-banners/mark-shown', [APIPromoBannerController::class, 'markShown']);

// Gozak Credit on/off for the app's Credit tab (public; personalised when a token is sent)
Route::get('/credit/availability',                 [APICreditController::class, 'availability'])->name('credit.availability');

// Products — IMPORTANT: specific routes BEFORE wildcard {id} route
Route::get('/products/lightning-deals',            [APIProductController::class, 'lightningDeals']);
// Search & recommendations (public; personalised when a token is sent)
Route::get('/search',                             [\App\Http\Controllers\APISearchController::class, 'search'])->name('search');
Route::get('/search/suggest',                     [\App\Http\Controllers\APISearchController::class, 'suggest'])->name('search.suggest');
Route::get('/search/trending',                    [\App\Http\Controllers\APISearchController::class, 'trending'])->name('search.trending');
Route::get('/products/recommendations',           [\App\Http\Controllers\APISearchController::class, 'recommendations'])->name('products.recommendations');
Route::get('/products',                            [APIProductController::class, 'index'])->name('products.index');
// Scan & Shop (in-store scanning, home delivery)
Route::get('/scan-shop/stores',                   [APIProductController::class, 'scanShopStores'])->name('scan-shop.stores');
Route::get('/scan-shop/lookup',                   [APIProductController::class, 'scanShopLookup'])->middleware('throttle:120,1')->name('scan-shop.lookup');
Route::get('/products/{id}',                       [APIProductController::class, 'show'])->name('products.show');
Route::get('/products/{id}/related',               [APIProductController::class, 'related'])->name('products.related');

// Reviews
Route::get('/product-reviews',                     [APIProductReviewController::class, 'index'])->name('product-reviews.index');

// Banners
Route::get('/banners',                             [APIBannerController::class, 'index'])->name('banners.index');

// ── Changes to the catalogue: signed-in STAFF only (were open to anyone before 5 Nov 2026) ──
Route::middleware(['auth:sanctum', 'api.staff'])->group(function () {
    Route::post('/brands',                              [APIBrandController::class, 'store']);
    Route::post('/brand-categories',                    [APIBrandController::class, 'storeBrandCategory']);
    Route::post('/products',                            [APIProductController::class, 'store']);
    Route::patch('/products/{id}',                      [APIProductController::class, 'updateSingleField']);
    Route::put('/products/{id}',                        [APIProductController::class, 'update']);
    Route::post('/upload',                              [APIProductController::class, 'uploadFile']);
    Route::post('/product-categories',                  [APIProductController::class, 'storeProductCategory']);
    Route::post('/banners',                             [APIBannerController::class, 'store']);
    Route::put('/product-reviews/{id}/company-comment', [APIProductReviewController::class, 'addCompanyComment']);
    Route::put('/product-reviews/{id}',                 [APIProductReviewController::class, 'update']);
    Route::delete('/product-reviews/{id}',              [APIProductReviewController::class, 'destroy']);
});

// Writing a review: signed-in customers (the app sends its token), so reviews are tied to a real account.
Route::post('/product-reviews', [APIProductReviewController::class, 'store'])->middleware(['auth:sanctum', 'throttle:10,1']);

// Legal / Privacy
Route::get('/privacy-policy', fn () => redirect('/privacy', 301))->name('privacy.policy');
Route::get('/user-data-safety', fn () => redirect('/delete-account', 301))->name('user.data-safety');

// Global settings (public — used on app launch before login)
// Store name, logo and contact details (Settings › Store details) for the website and app
Route::get('/store-info', [APISettingsController::class, 'storeInfo'])->name('store.info');
Route::get('/settings/global',                     [APISettingsController::class, 'global'])->name('settings.global');

// Webhook (no auth — Paystack calls this externally)
Route::post('/payment/webhook',                    [PaymentController::class, 'webhook'])->name('payment.webhook');
Route::post('/payment/opay/webhook',               [PaymentController::class, 'opayWebhook'])->name('payment.opay.webhook');
Route::get('/payment/gateways',                    [PaymentController::class, 'gateways'])->name('payment.gateways');
Route::get('/checkout/settings',                   [APIOrderController::class, 'checkoutSettings'])->name('checkout.settings');

// Health check
Route::get('/health', function () {
    return response()->json([
        'status'    => 'healthy',
        'timestamp' => now()->toDateTimeString(),
        'services'  => [
            'api'      => 'running',
            'database' => 'connected',
            'cache'    => 'available',
        ],
    ]);
});

// CSRF Token
Route::get('/sanctum/csrf-cookie', [CsrfCookieController::class, 'show'])->name('sanctum.csrf-cookie');

// ══════════════════════════════════════════════════════════════════════════════
//  FCM TEST ROUTES — development only, remove or guard in production
// ══════════════════════════════════════════════════════════════════════════════

// These had no login check, so anyone could send push notifications to
// customers. They now exist only on a developer machine (APP_ENV=local).
if (app()->environment('local')) {
    Route::prefix('fcm')->group(function () {
        Route::get('/test-connection',           [FcmTestController::class, 'testConnection']);
        Route::post('/send-test',                [FcmTestController::class, 'sendTestNotification']);
        Route::post('/test-lightning-single',    [FcmTestController::class, 'testLightningSingle']);
        Route::post('/test-lightning-multiple',  [FcmTestController::class, 'testLightningMultiple']);
    });
}

// ══════════════════════════════════════════════════════════════════════════════
//  AUTHENTICATED ROUTES (Sanctum required)
// ══════════════════════════════════════════════════════════════════════════════

// Logistics marketplace → GozakMart delivery updates (HMAC-signed, no login).
Route::post('/webhooks/logistics', \App\Http\Controllers\Logistics\LogisticsWebhookController::class)->middleware('throttle:120,1')->name('webhooks.logistics');

Route::middleware('auth:sanctum')->group(function () {

    // ── Rider app (delivery riders) ──────────────────────────────────────────
    Route::prefix('rider')->name('api.rider.')->group(function () {
        Route::get('/runs',                                  [\App\Http\Controllers\APIRiderController::class, 'runs'])->name('runs');
        Route::get('/runs/{batch}',                          [\App\Http\Controllers\APIRiderController::class, 'run'])->whereNumber('batch')->name('run');
        Route::post('/runs/{batch}/stops/{order}/deliver',   [\App\Http\Controllers\APIRiderController::class, 'deliver'])->whereNumber('batch')->name('deliver');
        Route::post('/runs/{batch}/stops/{order}/fail',      [\App\Http\Controllers\APIRiderController::class, 'fail'])->whereNumber('batch')->name('fail');
        Route::post('/runs/{batch}/stops/{order}/call',      [\App\Http\Controllers\APIRiderController::class, 'call'])->whereNumber('batch')->name('call');
    });

    // ── Auth ─────────────────────────────────────────────────────────────────
    Route::post('/logout',                          [APIAuthController::class, 'logout'])->name('auth.logout');
    Route::post('/email/verification-notification', [APIAuthController::class, 'sendEmailVerificationNotification'])->name('verification.send');

    // ── Gozak Credit (buy now, pay at the end of the month) ──────────────────
    Route::prefix('credit')->name('credit.')->group(function () {
        Route::get('/',                         [APICreditController::class, 'summary'])->name('summary');
        Route::post('/apply',                   [APICreditController::class, 'apply'])->middleware('throttle:5,1')->name('apply');
        Route::post('/quote',                   [APICreditController::class, 'quote'])->name('quote');
        Route::post('/pay-order',               [APICreditController::class, 'payOrder'])->middleware('throttle:20,1')->name('pay-order');
        Route::get('/statements',               [APICreditController::class, 'statements'])->name('statements');
        Route::get('/statements/{id}',          [APICreditController::class, 'statement'])->whereNumber('id')->name('statement');
        Route::get('/transactions',             [APICreditController::class, 'transactions'])->name('transactions');
        Route::post('/mandates/bank',           [APICreditController::class, 'linkBank'])->middleware('throttle:10,1')->name('link-bank');
        Route::post('/mandates/card',           [APICreditController::class, 'linkCard'])->middleware('throttle:10,1')->name('link-card');
        Route::post('/mandates/check',          [APICreditController::class, 'checkMandates'])->middleware('throttle:30,1')->name('check-mandates');
        Route::post('/mandates/{id}/primary',   [APICreditController::class, 'makePrimary'])->whereNumber('id')->name('mandate-primary');
        Route::delete('/mandates/{id}',         [APICreditController::class, 'removeMandate'])->whereNumber('id')->name('mandate-remove');
        Route::post('/repay',                   [APICreditController::class, 'repay'])->middleware('throttle:10,1')->name('repay');
        Route::post('/repay/verify',            [APICreditController::class, 'verifyRepay'])->middleware('throttle:30,1')->name('repay-verify');
    });

    // ── Bank accounts for refunds (account name verified with Paystack) ──────
    Route::get('/banks',                              [APIBankAccountController::class, 'banks'])->name('banks.index');
    Route::post('/bank-accounts/resolve',             [APIBankAccountController::class, 'resolve'])->middleware('throttle:10,1')->name('bank-accounts.resolve');
    Route::get('/bank-accounts',                      [APIBankAccountController::class, 'index'])->name('bank-accounts.index');
    Route::post('/bank-accounts',                     [APIBankAccountController::class, 'store'])->middleware('throttle:10,1')->name('bank-accounts.store');
    Route::patch('/bank-accounts/{id}/default',       [APIBankAccountController::class, 'makeDefault'])->whereNumber('id')->name('bank-accounts.default');
    Route::delete('/bank-accounts/{id}',              [APIBankAccountController::class, 'destroy'])->whereNumber('id')->name('bank-accounts.destroy');

    // ── Live chat with support agents ────────────────────────────────────────
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/status',                         [APIChatController::class, 'status'])->name('status');
        Route::get('/unread-count',                   [APIChatController::class, 'unreadCount'])->name('unread');
        Route::post('/pusher/auth',                   [APIChatController::class, 'pusherAuth'])->name('pusher-auth');
        Route::get('/conversations',                  [APIChatController::class, 'index'])->name('index');
        Route::post('/conversations',                 [APIChatController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::get('/conversations/{id}',             [APIChatController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('/conversations/{id}/messages',    [APIChatController::class, 'messages'])->whereNumber('id')->name('messages');
        Route::post('/conversations/{id}/messages',   [APIChatController::class, 'send'])->whereNumber('id')->middleware('throttle:40,1')->name('send');
        Route::post('/conversations/{id}/read',       [APIChatController::class, 'read'])->whereNumber('id')->name('read');
        Route::post('/conversations/{id}/typing',     [APIChatController::class, 'typing'])->whereNumber('id')->middleware('throttle:60,1')->name('typing');
        Route::post('/conversations/{id}/close',      [APIChatController::class, 'close'])->whereNumber('id')->name('close');
        Route::post('/conversations/{id}/rate',       [APIChatController::class, 'rate'])->whereNumber('id')->name('rate');
    });

    // ── User Profile ──────────────────────────────────────────────────────────
    Route::get('/user',                             [APIUserController::class, 'show'])->name('user.show');
    Route::put('/user',                             [APIUserController::class, 'update'])->name('user.update');
    Route::patch('/user',                           [APIUserController::class, 'updateField']);
    Route::post('/user/profile-picture',            [APIUserController::class, 'uploadProfilePicture']);
    Route::delete('/user',                          [APIUserController::class, 'destroy'])->name('user.destroy');

    // ── FCM Token & Notification Preferences ─────────────────────────────────
    // Flutter calls POST /api/user/fcm-token after every login / token refresh
    Route::post('/user/fcm-token',                  [APIUserController::class, 'updateFcmToken'])->name('user.fcm-token');
    // Flutter settings screen calls this to toggle notification types
    Route::put('/user/notification-preferences',    [APIUserController::class, 'updateNotificationPreferences'])->name('user.notification-preferences');

    // ── User-specific Settings ────────────────────────────────────────────────
    Route::get('/settings',                         [APISettingsController::class, 'show'])->name('settings.show');
    Route::post('/settings',                        [APISettingsController::class, 'store'])->name('settings.store');
    Route::put('/settings',                         [APISettingsController::class, 'update'])->name('settings.update');
    Route::patch('/settings',                       [APISettingsController::class, 'updateField']);

    // ── Orders ────────────────────────────────────────────────────────────────
    Route::get('/orders',                           [APIOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders',                          [APIOrderController::class, 'store'])->name('orders.store');
    Route::post('/checkout/quote',                  [APIOrderController::class, 'quote'])->name('checkout.quote');
    Route::post('/checkout/delivery-options',       [APIOrderController::class, 'deliveryOptions'])->middleware('throttle:30,1')->name('checkout.delivery-options');
    Route::get('/orders/{id}',                      [APIOrderController::class, 'show'])->name('orders.show');
    Route::put('/orders/{id}',                      [APIOrderController::class, 'update'])->name('orders.update');
    Route::patch('/orders/{id}',                    [APIOrderController::class, 'patch']);
    Route::delete('/orders/{id}',                   [APIOrderController::class, 'destroy'])->name('orders.destroy');
    Route::patch('/orders/{id}/status',             [APIOrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::put('/orders/{id}/status',               [APIOrderController::class, 'updateStatus']); // the app uses PUT
    Route::get('/orders/{id}/tracking',             [\App\Http\Controllers\APIOrderTrackingController::class, 'show'])->name('orders.tracking');
    Route::post('/orders/{id}/confirm-delivery',    [\App\Http\Controllers\APIOrderTrackingController::class, 'confirm'])->name('orders.confirm-delivery');
    Route::get('/orders/{id}/live-tracking',        [\App\Http\Controllers\APIOrderTrackingController::class, 'live'])->middleware('throttle:30,1')->name('orders.live-tracking');
    Route::post('/orders/{id}/rider-reply',         [\App\Http\Controllers\APIOrderTrackingController::class, 'reply'])->middleware('throttle:10,1')->name('orders.rider-reply');

    // In-app notification centre
    Route::get('/notifications',                    [\App\Http\Controllers\APIUserNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count',       [\App\Http\Controllers\APIUserNotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/notifications/read-all',          [\App\Http\Controllers\APIUserNotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read',         [\App\Http\Controllers\APIUserNotificationController::class, 'read'])->name('notifications.read');

    Route::get('/orders/{id}/barcode',              [APIOrderController::class, 'getBarcode'])->name('orders.barcode');
    Route::post('/orders/scan-barcode',             [APIOrderController::class, 'scanBarcode'])->name('orders.scan-barcode');

    // ── Addresses ─────────────────────────────────────────────────────────────
    Route::get('/addresses',                        [APIAddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses',                       [APIAddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{id}',                   [APIAddressController::class, 'update'])->name('addresses.update');
    Route::patch('/addresses/{id}',                 [APIAddressController::class, 'patch']);
    Route::delete('/addresses/{id}',                [APIAddressController::class, 'destroy'])->name('addresses.destroy');

    // ── Payments ──────────────────────────────────────────────────────────────
    Route::post('/payment/initialize',              [PaymentController::class, 'initializePayment'])->name('payment.initialize');
    // Direct card charging is switched off: it sent raw card numbers, CVV and PIN
    // through this server (PCI-DSS scope). The app pays through the gateway's own
    // hosted checkout (/payment/initialize → authorization_url) instead.
    // Route::post('/payment/charge',     [PaymentController::class, 'chargeCard'])->name('payment.charge');
    // Route::post('/payment/submit-otp', [PaymentController::class, 'submitOtp'])->name('payment.otp');
    // Route::post('/payment/submit-pin', [PaymentController::class, 'submitPin'])->name('payment.pin');
    Route::post('/payment/verify',                  [PaymentController::class, 'verifyPayment'])->name('payment.verify');
    Route::get('/payment/public-key',               [PaymentController::class, 'getPublicKey'])->name('payment.public-key');
    Route::get('/payment/history',                  [PaymentController::class, 'getPaymentHistory'])->name('payment.history');
    Route::get('/payment/success',                  [PaymentController::class, 'successPage'])->name('payment.success');
    Route::get('/payment/{reference}',              [PaymentController::class, 'getPayment'])->name('payment.show');

    // ── FCM (authenticated — token management & preferences via FcmTestController) ─
    Route::prefix('fcm')->group(function () {
        Route::post('/token',                       [FcmTestController::class, 'storeToken'])->name('fcm.store-token');
        Route::delete('/token',                     [FcmTestController::class, 'removeToken'])->name('fcm.remove-token');
        Route::get('/preferences',                  [FcmTestController::class, 'getPreferences'])->name('fcm.preferences');
        Route::put('/preferences',                  [FcmTestController::class, 'updatePreferences'])->name('fcm.update-preferences');
        Route::post('/test',                        [FcmTestController::class, 'sendTestNotification'])->name('fcm.test');
        Route::get('/notifications',                [\App\Http\Controllers\APIUserNotificationController::class, 'index'])->name('fcm.notifications');
        Route::post('/notifications/{notification}/read', [\App\Http\Controllers\APIUserNotificationController::class, 'read'])->name('fcm.mark-read');
        Route::post('/notifications/read-all',      [\App\Http\Controllers\APIUserNotificationController::class, 'readAll'])->name('fcm.mark-all-read');
    });
});

// ── Next.js shop (shop.gozakmart.ng) ──────────────────────────────────────────
// Same data as the Blade web shop; see App\Http\Controllers\Api\StorefrontController.
Route::prefix('storefront')->name('api.storefront.')->group(function () {
    $sf = \App\Http\Controllers\Api\StorefrontController::class;
    Route::get('/bootstrap',        [$sf, 'bootstrap'])->name('bootstrap');
    Route::get('/home',             [$sf, 'home'])->name('home');
    Route::get('/category/{id}',    [$sf, 'category'])->whereNumber('id')->name('category');
    Route::get('/brand/{id}',       [$sf, 'brand'])->whereNumber('id')->name('brand');
    Route::get('/search',           [$sf, 'search'])->name('search');
    Route::get('/deals',            [$sf, 'deals'])->name('deals');
    Route::get('/products/{id}',    [$sf, 'product'])->whereNumber('id')->name('product');
    Route::post('/cart',            [$sf, 'cart'])->middleware('throttle:120,1')->name('cart');

    Route::middleware('auth:sanctum')->group(function () use ($sf) {
        Route::post('/checkout/place',      [$sf, 'place'])->middleware('throttle:10,1')->name('checkout.place');
        Route::get('/orders',               [$sf, 'orders'])->name('orders');
        Route::get('/orders/{id}',          [$sf, 'order'])->name('order');
        Route::post('/orders/{id}/pay',     [$sf, 'pay'])->middleware('throttle:10,1')->name('order.pay');
        Route::get('/wishlist',             [$sf, 'wishlist'])->name('wishlist');
        Route::post('/wishlist/toggle',     [$sf, 'toggleWishlist'])->name('wishlist.toggle');
        Route::get('/addresses',            [$sf, 'addresses'])->name('addresses');
        Route::post('/addresses',           [$sf, 'saveAddress'])->name('addresses.store');
        Route::put('/addresses/{id}',       [$sf, 'saveAddress'])->whereNumber('id')->name('addresses.update');
        Route::delete('/addresses/{id}',    [$sf, 'deleteAddress'])->whereNumber('id')->name('addresses.destroy');
    });
});
