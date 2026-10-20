<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

// Controllers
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

/*
|--------------------------------------------------------------------------
| 1. FRONTEND WEBSITE ROUTES (Blade Monolith)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/about', function () {
    return view('about');
});

Route::get('/services', function () {
    $services = DB::table('service_types')->get();
    return view('services', compact('services'));
});

Route::get('/contact', function () {
    return view('contact');
});

Route::get('/service', function (Request $request) {
    $id = $request->query('id');
    $service = DB::table('service_types')->where('id', $id)->first();
    if (!$service) abort(404);
    
    return view('service-details', compact('service'));
});


/*
|--------------------------------------------------------------------------
| 2. ADMIN & DASHBOARD VIEWS (Blade Monolith)
|--------------------------------------------------------------------------
*/

// Grouped Admin routes so /admin/customers, /admin/orders, etc., work correctly
Route::prefix('admin')->group(function () {
    Route::get('/', function () {
        return view('admin.index');
    })->name('admin.dashboard');

    Route::get('/branches', function () {
        return view('admin.branches');
    });

    Route::get('/customers', function () {
        return view('admin.customers');
    });

    Route::get('/messages', function () {
        return view('admin.messages');
    });

    Route::get('/newsletter', function () {
        return view('admin.newsletter');
    });

    Route::get('/operations', function () {
        return view('admin.operations');
    });

    Route::get('/orders', function () {
        return view('admin.orders');
    });

    Route::get('/orders/tracking', function () {
        return view('admin.orders.tracking');
    });

    Route::get('/reports', function () {
        return view('admin.reports');
    })->name('admin.reports');

    Route::get('/services', function () {
        return view('admin.services');
    })->name('admin.services');

    Route::get('/settings', function () {
        return view('admin.settings');
    })->name('admin.settings');

    Route::get('/staff', function () {
        return view('admin.staff');
    })->name('admin.staff');
});

// Other Dashboard Routes
Route::get('/dashboard', function () {
    return view('dashboard.index');
});

Route::get('/orders/new', function () {
    return view('dashboard.new-order');
});

Route::get('/pricing', function () {
    return view('pricing');
});


/*
|--------------------------------------------------------------------------
| 3. AUTHENTICATION & GUEST VIEWS
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/staff/login', [AuthController::class, 'login']);

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::get('/reset-password', function (Request $request) {
        return view('auth.reset-password', [
            'token' => $request->query('token'),
            'email' => $request->query('email')
        ]);
    })->name('password.reset');

    Route::get('/staff/login', function () {
        return view('auth.staff-login'); 
    })->name('staff.login');

    Route::get('/staff/forgot-password', function () {
        return view('auth.staff-forgot-password');
    })->name('staff.password.request');
});

Route::middleware('auth')->group(function () {
    Route::get('/verify-email', function (Request $request) {
        return view('auth.verify-email', [
            'error' => $request->query('error')
        ]);
    })->name('verification.notice');
});

// 1. Web Session Logout Route
    Route::post('/logout', function (\Illuminate\Http\Request $request) {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect('/staff/login'); // Or redirect('/login') depending on your default
    })->name('logout');

    // 2. Existing Verify Email Route
    Route::get('/verify-email', function (\Illuminate\Http\Request $request) {
        return view('auth.verify-email', [
            'error' => $request->query('error')
        ]);
    })->name('verification.notice');
    

/*
|--------------------------------------------------------------------------
| 4. BACKEND API ROUTES (Prefixed with /api)
|--------------------------------------------------------------------------
*/

Route::prefix('api')->group(function () {

    // --- TEMPORARY SETUP ROUTES ---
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

    // --- PUBLIC DATA & CALLBACKS ---
    Route::get('/services', [ServicePricingController::class, 'index']);
    Route::get('/settings', [SettingController::class, 'index']);
    Route::get('/services/{id}', [ServicePricingController::class, 'show']);

    Route::post('/contact', [ContactMessageController::class, 'store']);
    Route::post('/contact-messages', [ContactMessageController::class, 'store']);
    Route::post('/mpesa/callback', [MpesaController::class, 'callback']);
    Route::post('/newsletter-subscriptions', [NewsletterController::class, 'store']);

    // --- GOOGLE OAUTH ---
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

    // --- STAFF AUTHENTICATION ---
    Route::post('/staff/login', [AuthController::class, 'login']);
    Route::post('/staff/forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/staff/reset-password', [PasswordResetController::class, 'resetPassword']);
    Route::post('/admin/forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/admin/reset-password', [PasswordResetController::class, 'resetPassword']);

    // --- CUSTOMER AUTHENTICATION ---
    Route::post('/customer/register', [CustomerAuthController::class, 'register']);
    Route::post('/customer/login', [CustomerAuthController::class, 'login']);
    Route::post('/customer/forgot-password', [CustomerPasswordResetController::class, 'sendResetLink']);
    Route::post('/customer/reset-password', [CustomerPasswordResetController::class, 'resetPassword']);
    Route::get('/customer/email/verify/{id}/{hash}', [CustomerAuthController::class, 'verifyEmail'])->name('verification.verify');

    // --- PROTECTED ROUTES (Requires Login Token) ---
    Route::middleware('auth:sanctum')->group(function () {

        // 🟡 BUSINESS OWNER & STORE MANAGER (Super Admin & Admin)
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

            // Services & Pricing
            Route::post('/admin/services', [ServicePricingController::class, 'storeService']);
            Route::post('/admin/services/bulk-delete', [ServicePricingController::class, 'bulkDelete']);
            Route::match(['put', 'post'], '/admin/services/{id}', [ServicePricingController::class, 'updateService']);
            Route::delete('/admin/services/{id}', [ServicePricingController::class, 'destroy']);
            Route::post('/admin/services/{id}/pricing', [ServicePricingController::class, 'storePricing']);
            Route::delete('/admin/services/{serviceId}/pricing/{ruleId}', [ServicePricingController::class, 'destroyPricing']);
            
            // Order Management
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

            // Stock, Usage & Inventory
            Route::get('/admin/stock', [InventoryController::class, 'getStock']);
            Route::post('/admin/stock', [InventoryController::class, 'storeStockItem']);
            Route::get('/admin/stock-usage', [InventoryController::class, 'getUsage']);
            Route::post('/admin/stock-usage', [InventoryController::class, 'recordUsage']);
            Route::get('/admin/purchases', [InventoryController::class, 'getPurchases']);
            Route::post('/admin/purchases', [InventoryController::class, 'storePurchase']);

            // Newsletter Admin
            Route::get('/admin/newsletter', [NewsletterController::class, 'index']);
            Route::delete('/admin/newsletter/{id}', [NewsletterController::class, 'destroy']);
            Route::post('/admin/newsletter/bulk-email', [NewsletterController::class, 'bulkEmail']);

            // Reports & Analytics
            Route::get('/admin/reports/export', [ReportController::class, 'export']);
        });

        // 🟢 DAILY OPERATIONS (All Admins, Frontdesk & Staff)
        Route::get('/admin/dashboard', [DashboardController::class, 'index']);
        Route::get('/admin/services', [ServicePricingController::class, 'index']);
        
        Route::get('/admin/notifications', [NotificationController::class, 'index']);
        Route::post('/admin/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/admin/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

        Route::get('/admin/contact-messages', [ContactMessageController::class, 'index']);
        Route::put('/admin/contact-messages/{id}/read', [ContactMessageController::class, 'markAsRead']);
        Route::delete('/admin/contact-messages/{id}', [ContactMessageController::class, 'destroy']);

        Route::get('/admin/reviews', [ReviewController::class, 'adminIndex']);
        Route::delete('/admin/reviews/{id}', [ReviewController::class, 'destroy']);

        Route::prefix('staff')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            
            Route::get('/pos/orders', [OrderController::class, 'index']);
            Route::post('/pos/orders', [OrderController::class, 'storePOSOrder']);
            Route::get('/pos/orders/scan/{barcode}', [OrderController::class, 'scanBarcode']);
            
            Route::post('/pos/orders/{id}/status', [OrderController::class, 'updateStatus']);
            Route::post('/pos/orders/{id}/pay', [OrderController::class, 'markAsPaid']);
            
            Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
            Route::get('/customers/lookup', [CustomerController::class, 'lookup']); 
        });

        Route::get('/admin/customers', [CustomerController::class, 'index']);
        Route::get('/admin/customers/export', [CustomerController::class, 'exportContacts']);
        Route::get('/admin/customers/{id}', [CustomerController::class, 'show']);
        Route::post('/admin/customers/{id}/loyalty', [CustomerController::class, 'adjustLoyalty']);

        // 🔵 CUSTOMER PORTAL
        Route::prefix('customer')->group(function () {
            Route::post('/logout', [CustomerAuthController::class, 'logout']);
            Route::get('/me', [CustomerAuthController::class, 'me']);
            Route::put('/profile', [CustomerAuthController::class, 'updateProfile']);
            
            Route::get('/orders', [OrderController::class, 'customerOrders']);
            Route::post('/orders', [OrderController::class, 'storeOnlineOrder']);
            
            Route::get('/reviews', [ReviewController::class, 'customerIndex']);
            Route::post('/reviews', [ReviewController::class, 'store']);

            Route::post('/mpesa/pay', [MpesaController::class, 'initiatePayment']);
            Route::post('/email/resend', [CustomerAuthController::class, 'resendVerification']);
        });

    });
});