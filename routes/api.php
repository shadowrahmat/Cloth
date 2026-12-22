<?php

use App\Http\Controllers\Api\V1\Admin\AppearanceController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\BlogController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\CouponController;
use App\Http\Controllers\Api\V1\Admin\CustomerController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\EmailTemplateController;
use App\Http\Controllers\Api\V1\Admin\HomepageBuilderController;
use App\Http\Controllers\Api\V1\Admin\InventoryController;
use App\Http\Controllers\Api\V1\Admin\LogisticsController;
use App\Http\Controllers\Api\V1\Admin\MediaController;
use App\Http\Controllers\Api\V1\Admin\MessageController;
use App\Http\Controllers\Api\V1\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Api\V1\Admin\OrderController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\Admin\ResourceController;
use App\Http\Controllers\Api\V1\Admin\ReturnController;
use App\Http\Controllers\Api\V1\Admin\ReviewController;
use App\Http\Controllers\Api\V1\Admin\RoleController;
use App\Http\Controllers\Api\V1\Admin\SettingsController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Customer\CustomerAuthController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\CustomerReturnController;
use App\Http\Controllers\Api\V1\Public\BlogController as PublicBlogController;
use App\Http\Controllers\Api\V1\Public\CartController;
use App\Http\Controllers\Api\V1\Public\CheckoutController;
use App\Http\Controllers\Api\V1\Public\PublicController;
use App\Http\Controllers\Api\V1\Public\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes V1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // -------------------------------------------------------------
    // Public API: /api/v1/public
    // -------------------------------------------------------------
    Route::prefix('public')->group(function () {
        Route::get('/homepage', [PublicController::class, 'homepage']);
        Route::get('/categories', [PublicController::class, 'categories']);
        Route::get('/products', [PublicController::class, 'products']);
        Route::get('/products/facets', [PublicController::class, 'productFacets']);
        Route::get('/products/{slug}', [PublicController::class, 'productDetail']);
        Route::post('/products/{id}/reviews', [PublicController::class, 'addReview'])->middleware('throttle:5,1');
        Route::get('/search', [PublicController::class, 'search']);
        Route::get('/collections', [PublicController::class, 'collections']);
        Route::get('/collections/{slug}', [PublicController::class, 'collectionDetail']);
        Route::get('/pages/{slug}', [PublicController::class, 'page']);
        Route::get('/blog', [PublicBlogController::class, 'index']);
        Route::get('/blog/{slug}', [PublicBlogController::class, 'show']);
        Route::post('/contact', [PublicController::class, 'submitContact'])->middleware('throttle:5,1');
        Route::post('/newsletter/subscribe', [PublicController::class, 'subscribeNewsletter'])->middleware('throttle:5,1');
        Route::get('/settings', [PublicController::class, 'settings']);
        Route::get('/site', [PublicController::class, 'site']);
        Route::get('/shipping-methods', [CheckoutController::class, 'getShippingMethods']);
        Route::post('/track-order', [CheckoutController::class, 'trackOrder'])->middleware('throttle:15,1');

        // Shopping Cart
        Route::get('/cart', [CartController::class, 'get']);
        Route::post('/cart/add', [CartController::class, 'add']);
        Route::put('/cart/items/{id}', [CartController::class, 'updateQuantity']);
        Route::delete('/cart/items/{id}', [CartController::class, 'remove']);
        Route::post('/cart/coupon', [CartController::class, 'validateCoupon'])->middleware('throttle:15,1');

        // Wishlist
        Route::get('/wishlist', [WishlistController::class, 'index']);
        Route::post('/wishlist/toggle', [WishlistController::class, 'toggle']);

        // Checkout
        Route::post('/checkout', [CheckoutController::class, 'process'])->middleware('throttle:10,1');
    });

    // Steadfast pushes parcel status changes here (bearer token checked in the controller)
    Route::post('/webhooks/steadfast', [LogisticsController::class, 'webhook'])->middleware('throttle:120,1');

    // -------------------------------------------------------------
    // Customer API: /api/v1/customer
    // -------------------------------------------------------------
    Route::prefix('customer')->group(function () {
        // 10 attempts per minute per IP to slow down credential stuffing.
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('/register', [CustomerAuthController::class, 'register']);
            Route::post('/login', [CustomerAuthController::class, 'login']);
        });

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/me', [CustomerAuthController::class, 'me']);
            Route::put('/profile', [CustomerAuthController::class, 'updateProfile']);
            Route::post('/logout', [CustomerAuthController::class, 'logout']);

            Route::get('/orders', [CustomerOrderController::class, 'orders']);
            Route::get('/orders/{orderNumber}', [CustomerOrderController::class, 'orderDetail']);
            Route::post('/orders/{orderNumber}/returns', [CustomerReturnController::class, 'store']);
            Route::get('/returns', [CustomerReturnController::class, 'index']);
            Route::get('/addresses', [CustomerOrderController::class, 'getAddresses']);
            Route::post('/addresses', [CustomerOrderController::class, 'storeAddress']);
            Route::delete('/addresses/{id}', [CustomerOrderController::class, 'deleteAddress']);
        });
    });

    // -------------------------------------------------------------
    // Admin API: /api/v1/admin
    // -------------------------------------------------------------
    Route::prefix('admin')->group(function () {
        Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');

        Route::middleware(['auth:sanctum', 'admin'])->group(function () {
            Route::get('/me', [AdminAuthController::class, 'me']);
            Route::post('/logout', [AdminAuthController::class, 'logout']);

            // Dashboard & Badges
            Route::get('/dashboard', [DashboardController::class, 'index']);
            Route::get('/dashboard/badges', [DashboardController::class, 'badges']);
            Route::get('/search', [DashboardController::class, 'search']);

            // Reports & Analytics
            Route::get('/reports', [ReportController::class, 'index']);
            Route::get('/reports/sales', [ReportController::class, 'sales']);

            // Customers Directory
            Route::get('/customers', [CustomerController::class, 'index']);
            Route::get('/customers/{id}', [CustomerController::class, 'show']);

            // Coupons & Promotions
            Route::apiResource('coupons', CouponController::class);

            // Inquiries & B2B Messages
            Route::get('/messages', [MessageController::class, 'index']);
            Route::put('/messages/{id}', [MessageController::class, 'update']);
            Route::delete('/messages/{id}', [MessageController::class, 'destroy']);

            // Returns & Exchanges
            Route::get('/returns', [ReturnController::class, 'index']);
            Route::put('/returns/{id}', [ReturnController::class, 'update']);

            // Logistics & Courier (Steadfast)
            Route::get('/logistics', [LogisticsController::class, 'index']);
            Route::get('/logistics/eligible', [LogisticsController::class, 'eligible']);
            Route::get('/logistics/balance', [LogisticsController::class, 'balance']);
            Route::post('/logistics/consignment', [LogisticsController::class, 'createConsignment'])->middleware('throttle:30,1');
            Route::post('/logistics/refresh', [LogisticsController::class, 'refreshAll'])->middleware('throttle:10,1');
            Route::post('/logistics/bulk-book', [LogisticsController::class, 'bulkBook'])->middleware('throttle:10,1');
            Route::get('/logistics/{id}/track', [LogisticsController::class, 'trackStatus'])->whereNumber('id');
            // API keys: admins only
            Route::get('/courier-settings', [LogisticsController::class, 'settings'])->middleware('admin:full');
            Route::put('/courier-settings', [LogisticsController::class, 'saveSettings'])->middleware('admin:full');
            Route::post('/courier-settings/webhook-token', [LogisticsController::class, 'rotateWebhookToken'])->middleware('admin:full');

            // Reviews & Ratings Moderation
            Route::get('/reviews', [ReviewController::class, 'index']);
            Route::put('/reviews/{id}/toggle-approval', [ReviewController::class, 'toggleApproval']);
            Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

            // Blog & Editorial Engine
            Route::apiResource('blog', BlogController::class);

            // Security Audit Logs
            Route::get('/audit-logs', [AuditLogController::class, 'index']);

            // Specialized Catalog & Product Management
            Route::get('/products/export', [ProductController::class, 'export']);
            Route::post('/products/import', [ProductController::class, 'import']);
            Route::post('/products/bulk', [ProductController::class, 'bulk']);
            Route::post('/products/{id}/duplicate', [ProductController::class, 'duplicate']);
            Route::apiResource('products', ProductController::class);

            // Categories Management
            Route::get('/categories', [CategoryController::class, 'index']);
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::get('/categories/{id}', [CategoryController::class, 'show']);
            Route::put('/categories/{id}', [CategoryController::class, 'update']);
            Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

            // Specialized Order Management
            Route::get('/orders', [OrderController::class, 'index']);
            Route::post('/orders/bulk-status', [OrderController::class, 'bulkStatus']);
            Route::get('/orders/invoices', [OrderController::class, 'bulkInvoices']);
            Route::get('/orders/{id}', [OrderController::class, 'show']);
            Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']);
            Route::get('/orders/{id}/invoice', [OrderController::class, 'downloadInvoice']);

            // Specialized Inventory Management
            Route::get('/inventory', [InventoryController::class, 'index']);
            Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock']);
            Route::get('/inventory/movements', [InventoryController::class, 'movements']);

            // Media Library
            Route::get('/media', [MediaController::class, 'index']);
            Route::post('/media/upload', [MediaController::class, 'upload']);
            Route::post('/media/bulk', [MediaController::class, 'bulk']);
            Route::put('/media/{id}', [MediaController::class, 'update']);
            Route::get('/media/{id}/usage', [MediaController::class, 'usage']);
            Route::post('/media/{id}/optimize', [MediaController::class, 'optimize']);
            Route::delete('/media/{id}', [MediaController::class, 'destroy']);

            // Homepage Builder
            Route::get('/homepage-builder', [HomepageBuilderController::class, 'index']);
            Route::post('/homepage-builder', [HomepageBuilderController::class, 'store']);
            Route::put('/homepage-builder/{id}', [HomepageBuilderController::class, 'update']);
            Route::post('/homepage-builder/reorder', [HomepageBuilderController::class, 'reorder']);
            Route::post('/homepage-builder/publish', [HomepageBuilderController::class, 'publish']);
            Route::post('/homepage-builder/discard', [HomepageBuilderController::class, 'discard']);
            Route::post('/preview-token', [HomepageBuilderController::class, 'previewToken'])->middleware('throttle:30,1');

            // Earlier versions of the homepage, site customize, pages and blog posts
            Route::get('/revisions', [\App\Http\Controllers\Api\V1\Admin\RevisionController::class, 'index']);
            Route::get('/revisions/{id}', [\App\Http\Controllers\Api\V1\Admin\RevisionController::class, 'show']);
            Route::post('/revisions/{id}/restore', [\App\Http\Controllers\Api\V1\Admin\RevisionController::class, 'restore']);
            Route::delete('/homepage-builder/{id}', [HomepageBuilderController::class, 'destroy']);

            // System Settings
            Route::get('/settings', [SettingsController::class, 'index']);
            Route::post('/settings', [SettingsController::class, 'update']);

            // Newsletter subscribers as a CSV (for Mailchimp etc.)
            Route::get('/newsletter-subscribers/export', [NewsletterSubscriberController::class, 'export']);

            // Email templates, mail setup and sent-mail log
            Route::get('/email-templates', [EmailTemplateController::class, 'index']);
            Route::put('/email-templates/{key}', [EmailTemplateController::class, 'update']);
            Route::post('/email-templates/{key}/preview', [EmailTemplateController::class, 'preview']);
            Route::post('/email-templates/{key}/test', [EmailTemplateController::class, 'test'])->middleware('throttle:10,1');
            Route::post('/email-templates/{key}/reset', [EmailTemplateController::class, 'reset']);
            Route::get('/email-settings', [EmailTemplateController::class, 'settings'])->middleware('admin:full');
            Route::put('/email-settings', [EmailTemplateController::class, 'saveSettings'])->middleware('admin:full');
            Route::get('/email-logs', [EmailTemplateController::class, 'logs']);

            // Site Customize (logo, header, footer, contact, SEO)
            Route::get('/appearance', [AppearanceController::class, 'show']);
            Route::put('/appearance', [AppearanceController::class, 'update']);
            Route::post('/appearance/reset', [AppearanceController::class, 'reset']);
            Route::post('/appearance/discard-draft', [AppearanceController::class, 'discardDraft']);

            // RBAC (Users & Roles): admins only, so a manager can't grant themselves admin.
            Route::middleware('admin:full')->group(function () {
                Route::apiResource('users', UserController::class);
                Route::apiResource('roles', RoleController::class);
            });

            // Generic Resource Registry CRUD
            Route::get('/resources/{resource}', [ResourceController::class, 'index']);
            Route::post('/resources/{resource}', [ResourceController::class, 'store']);
            Route::get('/resources/{resource}/{id}', [ResourceController::class, 'show']);
            Route::put('/resources/{resource}/{id}', [ResourceController::class, 'update']);
            Route::delete('/resources/{resource}/{id}', [ResourceController::class, 'destroy']);
        });
    });
});
