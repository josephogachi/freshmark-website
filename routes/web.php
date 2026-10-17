<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application.
|
*/

// --- 1. API HEALTH CHECK (Default Route) ---
Route::get('/', function () {
    return response()->json([
        'app' => 'Freshmark Dry Cleaners API',
        'status' => 'active',
        'timestamp' => now()->toIso8601String(),
    ]);
});

// --- 2. CLEAR CACHE (Temporary Route) ---
Route::get('/clear-cache', function() {
    Artisan::call('optimize:clear');
    return "Cache cleared successfully!";
});

// --- 3. CPANEL DEPLOYMENT & MAINTENANCE TASKS ---
// Usage: https://api.freshmarkdrycleaners.co.ke/run-cpanel-tasks?token=your_secure_random_string_here
Route::get('/run-cpanel-tasks', function (Request $request) {
    
    // IMPORTANT: Change this to your hard-to-guess password/string!
    $secretToken = 'your_secure_random_string_here'; 

    if ($request->query('token') !== $secretToken) {
        return response()->json(['error' => 'Unauthorized access. Invalid token.'], 401);
    }

    try {
        // Clear all caches
        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        
        // Create the public storage symlink for uploaded images/documents
        Artisan::call('storage:link');

        // Automatically add long_description and gallery columns to service_types
        Schema::table('service_types', function (Blueprint $table) {
            if (!Schema::hasColumn('service_types', 'long_description')) {
                $table->longText('long_description')->nullable()->after('description');
            }
            if (!Schema::hasColumn('service_types', 'gallery')) {
                $table->json('gallery')->nullable()->after('image_url');
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'All caches cleared, storage linked, and service_types table successfully migrated!'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Failed to execute commands: ' . $e->getMessage()
        ], 500);
    }
    
  
});
Route::get('/clear-cache', function() {
    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    return response()->json(['message' => 'Laravel cache cleared successfully!']);
});