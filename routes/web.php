<?php

use App\Http\Controllers\Admin\ArtistApplicationReviewController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\RevenueReportController;
use App\Http\Controllers\AdminOrderController as PrintletAdminOrderController;
use App\Http\Controllers\ArtistApplicationController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderNowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Livewire\Admin\ArtistApplicationManager;
use App\Livewire\Admin\CatalogManager;
use App\Livewire\Admin\ContactMessageManager;
use App\Livewire\Admin\DesignModeration;
use App\Livewire\Admin\DiscountCodeManager;
use App\Livewire\Admin\FulfillmentSettings;
use App\Livewire\Admin\ListingCosts;
use App\Livewire\Admin\PricingLimits;
use App\Livewire\Admin\RoleManager;
use App\Livewire\Admin\WalletManager;
use App\Livewire\Artist\BecomeArtist;
use App\Livewire\Artist\Designs\Create as ArtistDesignsCreate;
use App\Livewire\Artist\Designs\Index as ArtistDesignsIndex;
use App\Livewire\Artist\Designs\Manage as ArtistDesignsManage;
use App\Livewire\Artist\DiscountCodes as ArtistDiscountCodes;
use App\Livewire\Artist\PricingSettings as ArtistPricingSettings;
use App\Livewire\Artist\PublicProfile as ArtistPublicProfile;
use App\Livewire\Artist\WalletDashboard;
use App\Livewire\ContactUs;
use App\Livewire\SellYourDesigns;
use Illuminate\Support\Facades\Route;

// Public storefront
Route::get('/', [ShopController::class, 'index'])->name('shop.index');
Route::get('/designs/{design:slug}', [ShopController::class, 'design'])->name('shop.design');
Route::get('/artists/{artist}', [ShopController::class, 'artist'])->name('shop.artist');
Route::get('/listings/{listing:slug}', [ShopController::class, 'listing'])->name('shop.listing');

// Public artist landing page
Route::get('/sell-your-designs', SellYourDesigns::class)->name('artists.join');
Route::permanentRedirect('/sell-your-art', '/sell-your-designs'); // the page's old address

// Public contact form
Route::get('/contact', ContactUs::class)->name('contact');

// Public legal & policy pages
Route::get('/shipping', fn () => view('pages.shipping'))->name('legal.shipping');
Route::get('/returns', fn () => view('pages.returns'))->name('legal.returns');
Route::get('/terms', fn () => view('pages.terms'))->name('legal.terms');
Route::get('/privacy', fn () => view('pages.privacy'))->name('legal.privacy');

// Printlet Webhook endpoint (CSRF-exempt)
Route::post('/webhooks/printlet', [WebhookController::class, 'handle'])->name('webhooks.printlet');

// Profile (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/artist/pricing', ArtistPricingSettings::class)->name('artist.pricing')->middleware(['artist.photo', 'permission:artist.pricing']);
    Route::get('/artist/wallet', WalletDashboard::class)->name('artist.wallet')->middleware(['artist.photo', 'permission:artist.wallet']);
    Route::get('/artist/profile', ArtistPublicProfile::class)->name('artist.profile')->middleware(['artist.photo', 'permission:artist.profile']);
    Route::get('/artist/discount-codes', ArtistDiscountCodes::class)->name('artist.discount-codes')->middleware(['artist.photo', 'permission:artist.discount-codes']);

    // Artist designs
    Route::get('/artist/designs', ArtistDesignsIndex::class)->name('designs.index')->middleware(['artist.photo', 'permission:designs.view']);
    Route::get('/artist/designs/create', ArtistDesignsCreate::class)->name('artist.designs.create')->middleware(['artist.photo', 'permission:designs.create']);
    Route::get('/artist/designs/{design:slug}', ArtistDesignsManage::class)->name('artist.designs.manage')->middleware(['artist.photo', 'permission:designs.view']);

    // Artist Application (Customer entry point & API)
    Route::get('/become-an-artist', BecomeArtist::class)->name('artist-applications.create');
    Route::get('/artist-applications/status', [ArtistApplicationController::class, 'status'])->name('artist-applications.status');
    Route::post('/artist-applications', [ArtistApplicationController::class, 'store'])->name('artist-applications.store');
});

// Guest-accessible cart routes (session-based, no auth required)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::middleware('throttle:cart')->group(function () {
    Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{lineKey}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{lineKey}', [CartController::class, 'remove'])->name('cart.remove');
});

// "Order now": buy one line from its listing page; guests get an account once their phone is verified.
Route::get('/order-now', [OrderNowController::class, 'show'])->name('order-now.show');
Route::middleware('throttle:checkout')->group(function () {
    Route::post('/order-now/start', [OrderNowController::class, 'start'])->name('order-now.start');
    Route::post('/order-now', [OrderNowController::class, 'store'])->name('order-now.store');
});

// WhatsApp code step of a pending cash-on-delivery checkout (also used by guests ordering now).
Route::middleware('throttle:checkout')->group(function () {
    Route::post('/checkout/discount', [CheckoutController::class, 'applyDiscount'])->name('checkout.discount.apply');
    Route::post('/checkout/discount/remove', [CheckoutController::class, 'removeDiscount'])->name('checkout.discount.remove');
    Route::get('/checkout/verify-phone', [CheckoutController::class, 'showPhoneVerification'])->name('checkout.verify-phone')->withoutMiddleware('throttle:checkout');
    Route::post('/checkout/verify-phone', [CheckoutController::class, 'verifyPhone']);
    Route::post('/checkout/verify-phone/resend', [CheckoutController::class, 'resendPhoneCode'])->name('checkout.verify-phone.resend');
});

// Authenticated customer routes
Route::middleware('auth')->group(function () {
    // Checkout — POST processes the order. Placing an order needs a verified email and is rate limited.
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show')->middleware('verified');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware(['verified', 'throttle:checkout']);
    Route::get('/order/{order}/confirmation', [CheckoutController::class, 'confirmation'])->name('order.confirmation');
    Route::post('/order/{order}/instapay-reference', [CheckoutController::class, 'updatePaymentReference'])->name('order.instapay-reference');

    // Customer order history — page + JSON data endpoint
    Route::get('/my-orders', [OrderController::class, 'myOrders'])->name('my-orders.index');
    Route::get('/my-orders/data', [OrderController::class, 'index'])->name('my-orders.data');
    Route::get('/my-orders/{order}', [OrderController::class, 'show'])->name('my-orders.show');
});

// Admin & Management routes
Route::middleware(['auth', EnsureUserIsAdmin::class])->group(function () {
    Route::get('/admin/design-moderation', DesignModeration::class)->name('design-moderation.index')->middleware('permission:designs.moderate');
    Route::get('/admin/catalog', CatalogManager::class)->name('catalog.index')->middleware('permission:catalog.view');
    Route::get('/admin/listing-costs', ListingCosts::class)->name('listing-costs.index')->middleware('permission:catalog.manage');
    Route::get('/orders', fn () => view('orders'))->name('orders.index')->middleware('permission:orders.view');
    Route::get('/customers', fn () => view('customers'))->name('customers.index')->middleware('permission:customers.view');
    Route::get('/admin/contact-messages', ContactMessageManager::class)->name('contact-messages.index')->middleware('permission:contact-messages.view');
    Route::get('/roles', RoleManager::class)->name('roles.index')->middleware('permission:roles.view');
    Route::get('/admin/discount-codes', DiscountCodeManager::class)->name('discount-codes.index')->middleware('permission:discount-codes.view');
    Route::get('/pricing-limits', PricingLimits::class)->name('pricing-limits.index')->middleware('permission:pricing-limits.index');
    Route::get('/revenue-report', [RevenueReportController::class, 'index'])->name('revenue-report.index')->middleware('permission:revenue-report.index');
    Route::get('/wallets', WalletManager::class)->name('wallets.index')->middleware('permission:wallets.index');
    Route::get('/artist-applications', ArtistApplicationManager::class)->name('artist-applications.index')->middleware('permission:artist-applications.index');
    Route::patch('/admin/artist-applications/{artistApplication}/under-review', [ArtistApplicationReviewController::class, 'markUnderReview'])->name('artist-applications.under-review')->middleware('permission:artist-applications.under-review');
    Route::post('/admin/artist-applications/{artistApplication}/approve', [ArtistApplicationReviewController::class, 'approve'])->name('artist-applications.approve')->middleware('permission:artist-applications.approve');
    Route::post('/admin/artist-applications/{artistApplication}/reject', [ArtistApplicationReviewController::class, 'reject'])->name('artist-applications.reject')->middleware('permission:artist-applications.reject');

    Route::get('/admin/orders', [AdminOrderController::class, 'index'])->name('orders.list')->middleware('permission:orders.view');
    Route::get('/admin/customers', [CustomerController::class, 'index'])->name('customers.list')->middleware('permission:customers.view');
    Route::patch('/admin/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.update-status')->middleware('permission:orders.update-status');
    Route::patch('/admin/orders/{order}/tracking', [AdminOrderController::class, 'updateTracking'])->name('orders.update-tracking')->middleware('permission:orders.update-status');
    Route::post('/admin/orders/{order}/verify-cod', [PrintletAdminOrderController::class, 'verifyCod'])->name('orders.verify-cod')->middleware('permission:orders.verify-cod');
    Route::post('/admin/orders/{order}/pay-fulfillment', [PrintletAdminOrderController::class, 'payFulfillment'])->name('orders.pay-fulfillment')->middleware('permission:orders.pay-fulfillment');
    Route::post('/admin/orders/{order}/cancel', [PrintletAdminOrderController::class, 'cancel'])->name('orders.cancel')->middleware('permission:orders.cancel');
    Route::get('/admin/fulfillment-settings', FulfillmentSettings::class)->name('fulfillment-settings.index')->middleware('permission:fulfillment.manage');
    Route::post('/admin/orders/{order}/verify-instapay', [PrintletAdminOrderController::class, 'verifyInstapay'])->name('orders.verify-instapay')->middleware('permission:orders.verify-instapay');
});

Route::view('/themes-preview', 'themes-preview')->name('themes.preview');

require __DIR__.'/auth.php';
