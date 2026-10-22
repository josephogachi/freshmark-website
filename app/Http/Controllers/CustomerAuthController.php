<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class CustomerAuthController extends Controller
{
    /**
     * Customers sign in through their OWN auth guard (see config/auth.php).
     * They must never share the default "web" guard, which belongs to staff (users table).
     */
    private const GUARD = 'customer';

    private function guard()
    {
        return Auth::guard(self::GUARD);
    }

    /**
     * Standardize phone number format (e.g., convert +2547... or 2547... or 07... to 07...)
     */
    private function formatPhone($phone)
    {
        // Remove all non-numeric characters (spaces, dashes, plus signs)
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $phone);

        // If it starts with 254, replace it with 0
        if (str_starts_with($cleanPhone, '254')) {
            $cleanPhone = '0' . substr($cleanPhone, 3);
        }

        return $cleanPhone;
    }

    /**
     * Generate a referral code that is not already in use.
     */
    private function generateReferralCode(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $code = strtoupper(Str::random(6));
            if (! Customer::where('referral_code', $code)->exists()) {
                return $code;
            }
        }

        return strtoupper(Str::random(8));
    }

    /**
     * Start the customer session safely (regenerating the ID prevents session fixation).
     */
    private function startSession(Request $request, Customer $customer): void
    {
        $this->guard()->login($customer);
        $request->session()->regenerate();
    }

    /**
     * Standard Email/Phone Registration
     */
    public function register(Request $request)
    {
        // Throttle sign-ups per IP (stops bulk fake accounts / referral-bonus farming)
        $ipKey = 'customer-register|' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 10)) {
            return response()->json(['message' => 'Too many sign-up attempts. Please try again later.'], 429);
        }
        RateLimiter::hit($ipKey, 3600);

        // 1. Strict Validation
        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email:rfc,dns|max:255|unique:customers',
            'password' => 'required|string|min:8|max:64',
            'friend_referral_code' => 'nullable|string|max:10',
        ]);

        $formattedPhone = $this->formatPhone($request->phone);

        if (! preg_match('/^0[17]\d{8}$/', $formattedPhone)) {
            return response()->json([
                'message' => 'Please enter a valid phone number (e.g. 0712345678).',
                'errors'  => ['phone' => ['Please enter a valid phone number (e.g. 0712345678).']],
            ], 422);
        }

        // Ensure unique formatted phone
        if (Customer::where('phone', $formattedPhone)->exists()) {
            return response()->json(['message' => 'The phone number has already been taken.'], 422);
        }

        try {
            // 2. Create the customer with a unique referral code
            $customer = Customer::create([
                'name' => strip_tags($request->name),
                'phone' => $formattedPhone,
                'email' => $request->email ? strtolower(trim($request->email)) : null,
                'password' => Hash::make($request->password),
                'referral_code' => $this->generateReferralCode(),
                'loyalty_balance' => 0,
            ]);

            // 3. Process referral reward safely
            $friendCode = strtoupper(trim((string) $request->friend_referral_code));
            if ($friendCode !== '') {
                $referrer = Customer::where('referral_code', $friendCode)->first();
                if ($referrer && $referrer->id !== $customer->id) {
                    $referrer->increment('loyalty_balance', 200);
                }
            }

            // 4. Start the customer web session (HttpOnly cookie - no token is handed to JavaScript)
            $this->startSession($request, $customer);

            return response()->json([
                'message' => 'Registration successful',
                'customer' => $customer,
            ], 201);

        } catch (\Illuminate\Database\QueryException $e) {
            // Duplicate phone/email that slipped past the checks (race condition)
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return response()->json(['message' => 'The phone number or email has already been taken.'], 422);
            }
            Log::error('Registration DB Error: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred during registration.'], 500);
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
            'phone' => 'required|string|max:20',
            'password' => 'required|string|max:128',
        ]);

        $formattedPhone = $this->formatPhone($request->phone);

        // 1. Rate limiting: per phone+IP (guessing one account) and per IP (spraying many accounts)
        $throttleKey = 'customer-login|' . Str::transliterate($formattedPhone . '|' . $request->ip());
        $ipKey = 'customer-login-ip|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            $seconds = max(RateLimiter::availableIn($throttleKey), RateLimiter::availableIn($ipKey));
            return response()->json([
                'message' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ], 429);
        }

        // 2. Fetch customer & verify password.
        //    A hash is computed even when the phone is unknown, so response time doesn't reveal
        //    which phone numbers have accounts.
        $customer = Customer::where('phone', $formattedPhone)->first();
        $passwordOk = $customer
            ? Hash::check($request->password, (string) $customer->password)
            : (Hash::make($request->password) && false);

        if (! $customer || ! $passwordOk) {
            RateLimiter::hit($throttleKey, 300);
            RateLimiter::hit($ipKey, 300);

            throw ValidationException::withMessages([
                'phone' => ['The provided credentials are incorrect.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        // 3. Upgrade the stored hash if the hashing settings have become stronger
        if (Hash::needsRehash($customer->password)) {
            $customer->forceFill(['password' => Hash::make($request->password)])->save();
        }

        // 4. Start the customer web session (HttpOnly cookie - no token is handed to JavaScript)
        $this->startSession($request, $customer);

        return response()->json([
            'message' => 'Login successful',
            'customer' => $customer,
        ]);
    }

    /**
     * Standard Logout
     */
    public function logout(Request $request)
    {
        $customer = $this->guard()->user();

        // Revoke any API tokens this customer may still have
        if ($customer) {
            $customer->tokens()->delete();
        }

        // Destroy the customer session
        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Get Current Authenticated Customer
     */
    public function me(Request $request)
    {
        // Hidden fields (password, remember_token, google_id) are stripped by the model
        return response()->json($request->user());
    }

    /**
     * Update the signed-in customer's own profile.
     * Only name / phone / email / password can change. Loyalty points and referral code never can.
     */
    public function updateProfile(Request $request)
    {
        $customer = $request->user();

        if (! $customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'phone' => 'sometimes|required|string|max:20',
            'email' => ['sometimes', 'nullable', 'email:rfc,dns', 'max:255', Rule::unique('customers', 'email')->ignore($customer->id)],
            'current_password' => 'required_with:password|nullable|string|max:128',
            'password' => 'sometimes|nullable|string|min:8|max:64',
        ]);

        $changes = [];

        if (array_key_exists('name', $validated)) {
            $changes['name'] = strip_tags($validated['name']);
        }

        if (array_key_exists('phone', $validated)) {
            $phone = $this->formatPhone($validated['phone']);

            if (! preg_match('/^0[17]\d{8}$/', $phone)) {
                throw ValidationException::withMessages(['phone' => ['Please enter a valid phone number (e.g. 0712345678).']]);
            }
            if (Customer::where('phone', $phone)->where('id', '!=', $customer->id)->exists()) {
                throw ValidationException::withMessages(['phone' => ['The phone number has already been taken.']]);
            }
            $changes['phone'] = $phone;
        }

        $emailChanged = false;
        if (array_key_exists('email', $validated)) {
            $email = $validated['email'] ? strtolower(trim($validated['email'])) : null;
            if ($email !== $customer->email) {
                $changes['email'] = $email;
                $changes['email_verified_at'] = null; // must be verified again
                $emailChanged = $email !== null;
            }
        }

        // Changing the password requires the current one
        if (! empty($validated['password'])) {
            if (! Hash::check((string) ($validated['current_password'] ?? ''), (string) $customer->password)) {
                throw ValidationException::withMessages(['current_password' => ['Your current password is incorrect.']]);
            }
            $changes['password'] = Hash::make($validated['password']);
            $customer->tokens()->delete();
        }

        if ($changes) {
            $customer->forceFill($changes)->save();
        }

        if ($emailChanged) {
            $customer->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'Profile updated successfully.',
            'customer' => $customer->fresh(),
        ]);
    }

    /**
     * Handle Email Verification Link Click
     * (The route is protected by the "signed" middleware, so the link can't be forged.)
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        $customer = Customer::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($customer->getEmailForVerification()))) {
            return redirect('/login?error=invalid_verification_link');
        }

        if ($customer->hasVerifiedEmail()) {
            return redirect('/dashboard?verified=success');
        }

        $customer->markEmailAsVerified();

        return redirect('/dashboard?verified=success');
    }

    /**
     * Resend the email verification notification.
     */
    public function resendVerification(Request $request)
    {
        $customer = $request->user();

        if (! $customer) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (! $customer->email) {
            return response()->json(['message' => 'Please add an email address to your profile first.'], 422);
        }

        if ($customer->hasVerifiedEmail()) {
            return response()->json(['message' => 'Your email is already verified.'], 400);
        }

        $customer->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link generated! Check your email inbox.'], 200);
    }

    // =========================================================================
    // GOOGLE OAUTH LOGIN & REGISTRATION
    // (Only used if you route to these methods. Your routes currently use GoogleAuthController,
    //  which must also sign customers in with Auth::guard('customer').)
    // =========================================================================

    public function redirectToGoogle()
    {
        // Stateful flow: Socialite checks the "state" value, which blocks login-CSRF attacks
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $email = strtolower((string) $googleUser->getEmail());
            $emailVerifiedByGoogle = (bool) ($googleUser->user['email_verified'] ?? false);

            // Only trust an email address that Google itself has verified
            if ($email === '' || ! $emailVerifiedByGoogle) {
                return redirect('/login?error=google_email_unverified');
            }

            $customer = Customer::where('google_id', $googleUser->getId())->first();

            if (! $customer) {
                $customer = Customer::where('email', $email)->first();

                if ($customer) {
                    // Link Google to the existing account. If that account's email was never verified,
                    // someone else may have pre-registered it, so their password is invalidated.
                    $update = [
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar(),
                        'email_verified_at' => $customer->email_verified_at ?? now(),
                    ];

                    if (! $customer->email_verified_at) {
                        $update['password'] = Hash::make(Str::random(40));
                        $customer->tokens()->delete();
                    }

                    $customer->forceFill($update)->save();
                } else {
                    $customer = (new Customer)->forceFill([
                        'name' => strip_tags((string) $googleUser->getName()),
                        'email' => $email,
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar(),
                        'password' => Hash::make(Str::random(40)),
                        'referral_code' => $this->generateReferralCode(),
                        'loyalty_balance' => 0,
                        'email_verified_at' => now(),
                    ]);
                    $customer->save();
                }
            } else {
                $customer->forceFill([
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => $customer->email_verified_at ?? now(),
                ])->save();
            }

            $this->startSession($request, $customer);

            return redirect('/dashboard');

        } catch (\Exception $e) {
            Log::error('Google Auth Failed: ' . $e->getMessage());
            return redirect('/login?error=google_auth_failed');
        }
    }
}