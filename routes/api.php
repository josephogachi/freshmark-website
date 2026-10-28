<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\ServicePricingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\CustomerPasswordResetController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

// ==========================================
// 0. TEMPORARY SETUP ROUTES (Run once via browser)
//    These are public. Delete them once the tables exist.
// ==========================================
Route::get('/setup-newsletter-table', function () {
    if (!Schema::hasTable('newsletter_subscribers')) {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });
        return 'Newsletter table created successfully!';
    }
    return 'Newsletter table already exists.';
});

Route::get('/setup-reviews-table', function () {
    if (!Schema::hasTable('reviews')) {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->tinyInteger('rating'); // 1 to 5 stars
            $table->text('comment')->nullable();
            $table->timestamps();
        });
        return 'Reviews table created successfully!';
    }
    return 'Reviews table already exists.';
});

// ==========================================
// 1. PUBLIC ROUTES (No Login Required, no session needed)
// ==========================================

// Web & CMS Data
Route::get('/services', [ServicePricingController::class, 'index']);
Route::get('/settings', [SettingController::class, 'index']);
Route::get('/services/{id}', [ServicePricingController::class, 'show']);

// Forms & Callbacks (the M-Pesa callback must stay OUTSIDE the "web" group: it has no CSRF token)
Route::post('/contact', [ContactMessageController::class, 'store']);
Route::post('/contact-messages', [ContactMessageController::class, 'store']);
Route::post('/mpesa/callback', [MpesaController::class, 'callback']);

// Public Newsletter Subscription Endpoint (Linked to Footer)
Route::post('/newsletter-subscriptions', [NewsletterController::class, 'store']);

// Staff & Admin Authentication & Password Recovery (token based)
Route::post('/staff/login', [AuthController::class, 'login']);
Route::post('/staff/forgot-password', [PasswordResetController::class, 'sendResetLink']);
Route::post('/staff/reset-password', [PasswordResetController::class, 'resetPassword']);

// Aliases to catch /admin/ requests if the frontend calls them interchangeably
Route::post('/admin/forgot-password', [PasswordResetController::class, 'sendResetLink']);
Route::post('/admin/reset-password', [PasswordResetController::class, 'resetPassword']);

// Customer password recovery (no session needed)
Route::post('/customer/forgot-password', [CustomerPasswordResetController::class, 'sendResetLink']);
Route::post('/customer/reset-password', [CustomerPasswordResetController::class, 'resetPassword']);

// Account Verification Link Handler
Route::get('/customer/email/verify/{id}/{hash}', [CustomerAuthController::class, 'verifyEmail'])->name('verification.verify');


// ==========================================
// 2. CUSTOMER SESSION AUTH (needs the "web" group: cookies, session, CSRF)
// ==========================================
Route::middleware('web')->group(function () {

    // Google OAuth (Socialite stores its "state" value in the session)
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

    // Customer sign-up and sign-in
    Route::post('/customer/register', [CustomerAuthController::class, 'register']);
    Route::post('/customer/login', [CustomerAuthController::class, 'login']);

    // ----------------------------------------------------
    // 🔵 CUSTOMER PORTAL (signed in through the "customer" session guard)
    // ----------------------------------------------------
    Route::middleware('auth:customer')->prefix('customer')->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::get('/me', [CustomerAuthController::class, 'me']);

        // Profile Update Route for Dashboard Settings Panel
        Route::put('/profile', [CustomerAuthController::class, 'updateProfile']);

        // Online Orders
        Route::get('/orders', [OrderController::class, 'customerOrders']);
        Route::post('/orders', [OrderController::class, 'storeOnlineOrder']);

        // Customer Reviews
        Route::get('/reviews', [ReviewController::class, 'customerIndex']);
        Route::post('/reviews', [ReviewController::class, 'store']);

        // Online Payments
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);

        // Account Verification
        Route::post('/email/resend', [CustomerAuthController::class, 'resendVerification']);
    });
});


// ==========================================
// 3. STAFF & ADMIN ROUTES (Requires Sanctum token)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {

    // ----------------------------------------------------
    // 🟡 BUSINESS OWNER & STORE MANAGER (Super Admin & Admin)
    // ----------------------------------------------------
    Route::middleware('role:super_admin,admin')->group(function () {

        // Branch Management
        Route::get('/admin/branches', [BranchController::class, 'index']);
        Route::post('/admin/branches', [BranchController::class, 'store']);
        Route::put('/admin/branches/{id}', [BranchController::class, 'update']);
        Route::delete('/admin/branches/{id}', [BranchController::class, 'destroy']);

        // Staff Management
        Route::get('/admin/staff', [StaffController::class, 'index']);
        Route::post('/admin/staff', [StaffController::class, 'store']);
        Route::put('/admin/staff/{id}', [StaffController::class, 'update']);
        Route::delete('/admin/staff/{id}', [StaffController::class, 'destroy']);

        // --- SERVICES & PRICING ---
        Route::post('/admin/services', [ServicePricingController::class, 'storeService']);
        Route::post('/admin/services/bulk-delete', [ServicePricingController::class, 'bulkDelete']);
        Route::match(['put', 'post'], '/admin/services/{id}', [ServicePricingController::class, 'updateService']);
        Route::delete('/admin/services/{id}', [ServicePricingController::class, 'destroy']);
        Route::post('/admin/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
        Route::delete('/admin/services/{serviceId}/pricing/{ruleId}', [ServicePricingController::class, 'destroyPricing']);

        // --- ADMIN ORDER MANAGEMENT ---
        Route::post('/admin/orders/bulk-delete', [OrderController::class, 'bulkDelete']);
        Route::delete('/admin/orders/{id}', [OrderController::class, 'destroy']);
        Route::get('/admin/orders/{id}', [OrderController::class, 'show']);
        Route::post('/admin/orders/{id}/status', [OrderController::class, 'updateStatus']);

        // CMS Settings
        Route::post('/admin/settings', [SettingController::class, 'update']);

        // Expenses
        Route::get('/admin/expenses', [ExpenseController::class, 'index']);
        Route::post('/admin/expenses', [ExpenseController::class, 'store']);
        Route::delete('/admin/expenses/{id}', [ExpenseController::class, 'destroy']);

        // --- STOCK, USAGE & INVENTORY ---
        Route::get('/admin/stock', [InventoryController::class, 'getStock']);
        Route::post('/admin/stock', [InventoryController::class, 'storeStockItem']);
        Route::get('/admin/stock-usage', [InventoryController::class, 'getUsage']);
        Route::post('/admin/stock-usage', [InventoryController::class, 'recordUsage']);

        // Purchases
        Route::get('/admin/purchases', [InventoryController::class, 'getPurchases']);
        Route::post('/admin/purchases', [InventoryController::class, 'storePurchase']);

        // --- NEWSLETTER ADMIN MANAGEMENT ---
        Route::get('/admin/newsletter', [NewsletterController::class, 'index']);
        Route::delete('/admin/newsletter/{id}', [NewsletterController::class, 'destroy']);
        Route::post('/admin/newsletter/bulk-email', [NewsletterController::class, 'bulkEmail']);

        // --- REPORTS & ANALYTICS ---
        Route::get('/admin/reports/export', [ReportController::class, 'export']);
    });

    // ----------------------------------------------------
    // 🟢 DAILY OPERATIONS (All Admins, Frontdesk & Staff)
    // ----------------------------------------------------

    // Overview & Read-only Services
    Route::get('/admin/dashboard', [DashboardController::class, 'index']);
    Route::get('/admin/services', [ServicePricingController::class, 'index']);

    // Notifications
    Route::get('/admin/notifications', [NotificationController::class, 'index']);
    Route::post('/admin/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/admin/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Contact Messages
    Route::get('/admin/contact-messages', [ContactMessageController::class, 'index']);
    Route::put('/admin/contact-messages/{id}/read', [ContactMessageController::class, 'markAsRead']);
    Route::delete('/admin/contact-messages/{id}', [ContactMessageController::class, 'destroy']);

    // --- ADMIN REVIEWS MONITORING & DELETION ---
    Route::get('/admin/reviews', [ReviewController::class, 'adminIndex']);
    Route::delete('/admin/reviews/{id}', [ReviewController::class, 'destroy']);

    // Staff Profile & POS Engine
    Route::prefix('staff')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // POS Orders
        Route::get('/pos/orders', [OrderController::class, 'index']);
        Route::post('/pos/orders', [OrderController::class, 'storePOSOrder']);
        Route::get('/pos/orders/scan/{barcode}', [OrderController::class, 'scanBarcode']);

        // Updates (Status & Payments)
        Route::post('/pos/orders/{id}/status', [OrderController::class, 'updateStatus']);
        Route::post('/pos/orders/{id}/pay', [OrderController::class, 'markAsPaid']);

        // POS Payments & Customers
        Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
        Route::get('/customers/lookup', [CustomerController::class, 'lookup']);
    });

    // --- CRM & CUSTOMER MANAGEMENT ---
    Route::get('/admin/customers', [CustomerController::class, 'index']);
    Route::get('/admin/customers/export', [CustomerController::class, 'exportContacts']);
    Route::get('/admin/customers/{id}', [CustomerController::class, 'show']);
    Route::post('/admin/customers/{id}/loyalty', [CustomerController::class, 'adjustLoyalty']);
});