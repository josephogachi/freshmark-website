<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dynamically route password reset emails based on whether the user is a customer or staff
        ResetPassword::createUrlUsing(function ($notifiable, string $token) {
            $frontendUrl = env('FRONTEND_URL', 'https://freshmarkdrycleaners.co.ke');
            $email = urlencode($notifiable->getEmailForPasswordReset());
            
            // If the user is a customer, direct them to the customer reset portal
            if (isset($notifiable->role) && $notifiable->role === 'customer') {
                return "{$frontendUrl}/reset-password?token={$token}&email={$email}";
            }
            
            // For staff, admins, and super_admins, direct them to the staff/admin reset portal
            return "{$frontendUrl}/staff/reset-password?token={$token}&email={$email}";
        });
    }
}