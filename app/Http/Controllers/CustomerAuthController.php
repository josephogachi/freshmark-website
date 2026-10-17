<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class CustomerAuthController extends Controller
{
    /**
     * Standard Email/Phone Registration
     */
    public function register(Request $request)
    {
        // 1. Strict Validation
        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:15|unique:customers',
            'email' => 'nullable|email:rfc,dns|max:255|unique:customers',
            'password' => 'required|string|min:8|max:64', // Enforced min 8, max 64 for security
            'friend_referral_code' => 'nullable|string|max:10', 
        ]);

        try {
            // 2. Create the customer with a unique referral code
            $customer = Customer::create([
                'name' => strip_tags($request->name), // Basic XSS prevention on name
                'phone' => strip_tags($request->phone),
                'email' => $request->email ? strtolower(trim($request->email)) : null,
                'password' => Hash::make($request->password),
                'referral_code' => strtoupper(Str::random(6)), 
                'loyalty_balance' => 0,
            ]);

            // 3. Process referral reward safely
            if ($request->friend_referral_code) {
                $referrer = Customer::where('referral_code', $request->friend_referral_code)->first();
                if ($referrer && $referrer->id !== $customer->id) { // Prevent self-referral logic loop
                    $referrer->increment('loyalty_balance', 200);
                }
            }

            $token = $customer->createToken('customer_auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Registration successful',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'customer' => $customer
            ], 201);

        } catch (\Exception $e) {
            Log::error('Registration Error: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred during registration.'], 500);
        }
    }

    /**
     * Standard Phone/Password Login with Brute-Force Protection
     */
    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        // 1. Rate Limiting: Prevent Brute-Force Attacks (Max 5 attempts per minute per IP/Phone)
        $throttleKey = Str::transliterate(Str::lower($request->phone) . '|' . $request->ip());
        
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'phone' => ["Too many login attempts. Please try again in {$seconds} seconds."],
            ]);
        }

        // 2. Fetch User & Verify Password
        $customer = Customer::where('phone', $request->phone)->first();

        if (! $customer || ! Hash::check($request->password, $customer->password)) {
            // Record failed attempt
            RateLimiter::hit($throttleKey, 60);
            
            throw ValidationException::withMessages([
                // Generic error message prevents username enumeration attacks
                'phone' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Clear the rate limiter on successful login
        RateLimiter::clear($throttleKey);

        // 3. Security Decision: Delete old tokens (Enforces single-device login policy)
        // If you want users to stay logged in on both phone & laptop, comment this out.
        $customer->tokens()->delete();

        $token = $customer->createToken('customer_auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'customer' => $customer
        ]);
    }

    /**
     * Standard Logout
     */
    public function logout(Request $request)
    {
        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }

    /**
     * Get Current Authenticated User
     */
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    /**
     * Handle Email Verification Link Click
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        $customer = Customer::findOrFail($id);

        // Verify that the hash matches the customer's email
        if (! hash_equals((string) $hash, sha1($customer->getEmailForVerification()))) {
            // If invalid, redirect to login with an error
            $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'https://freshmarkdrycleaners.co.ke'));
            return redirect()->to(rtrim($frontendUrl, '/') . '/login?error=invalid_verification_link');
        }

        // Check if already verified
        if ($customer->hasVerifiedEmail()) {
            // Already verified, just send them to the dashboard
            $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'https://freshmarkdrycleaners.co.ke'));
            return redirect()->to(rtrim($frontendUrl, '/') . '/dashboard?verified=success');
        }

        // Mark as verified
        $customer->markEmailAsVerified();

        // Redirect directly to the Next.js Dashboard with the success parameter!
        // The React frontend will catch "?verified=success" and show the Welcome Modal.
        $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'https://freshmarkdrycleaners.co.ke'));
        return redirect()->to(rtrim($frontendUrl, '/') . '/dashboard?verified=success');
    }

    /**
     * Resend the email verification notification.
     */
    public function resendVerification(Request $request)
    {
        $customer = $request->user();

        if (!$customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Check if the user is already verified
        if ($customer->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Your email is already verified.'
            ], 400);
        }

        // Send the verification email
        $customer->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Verification link generated! Check your email inbox.'
        ], 200);
    }

    // =========================================================================
    // GOOGLE OAUTH LOGIN & REGISTRATION
    // =========================================================================

    /**
     * Redirects the user to the Google OAuth consent screen.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    /**
     * Handles the callback from Google, authenticates, and redirects to frontend.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000'));

            // Check if customer exists by Google ID or Email
            $customer = Customer::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            if (!$customer) {
                // Register a new customer via Google
                $customer = Customer::create([
                    'name' => strip_tags($googleUser->getName()),
                    'email' => $googleUser->getEmail(),
                    // IMPORTANT: Ensure your database migration allows `phone` to be nullable!
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    // Generate a highly secure random password for OAuth accounts
                    'password' => Hash::make(Str::password(32, true, true, true, false)), 
                    'referral_code' => strtoupper(Str::random(6)),
                    'loyalty_balance' => 0,
                    // Auto-verify email since Google already verified it
                    'email_verified_at' => now(), 
                ]);
            } else {
                // Update their profile picture and link Google ID if they originally signed up via email
                $customer->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    // Ensure email is marked verified if they log in via Google
                    'email_verified_at' => $customer->email_verified_at ?? now(),
                ]);
            }

            // Revoke old tokens for security (Single-device policy)
            $customer->tokens()->delete();

            // Generate Sanctum token
            $token = $customer->createToken('customer_auth_token')->plainTextToken;

            // Redirect back to the frontend's callback page securely
            return redirect()->to(rtrim($frontendUrl, '/') . '/auth/callback?token=' . $token);

        } catch (\Exception $e) {
            Log::error('Google Auth Failed: ' . $e->getMessage());
            $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000'));
            
            return redirect()->to(rtrim($frontendUrl, '/') . '/login?error=google_auth_failed');
        }
    }
}