<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Customer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class CustomerPasswordResetController extends Controller
{
    /**
     * Standardize phone number format (converts +2547..., 2547..., or 07... to 07...)
     */
    private function formatPhone($phone)
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($cleanPhone, '254')) {
            $cleanPhone = '0' . substr($cleanPhone, 3);
        }
        return $cleanPhone;
    }

    // 1. Verify Email Endpoint (Hit when customer clicks email link)
    public function verifyEmail(Request $request, $id, $hash)
    {
        $customer = Customer::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($customer->getEmailForVerification()))) {
            return response()->json(['message' => 'Invalid verification link.'], 403);
        }

        if ($customer->hasVerifiedEmail()) {
            return redirect('/dashboard?verified=success');
        }

        if ($customer->markEmailAsVerified()) {
            event(new Verified($customer));
        }

        // Redirect back to Blade Dashboard on success
        return redirect('/dashboard?verified=success');
    }

    // 2. Resend Verification Email
    public function resendVerification(Request $request)
    {
        $customer = $request->user();

        if ($customer->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.'], 400);
        }

        $customer->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent!']);
    }

    // 3. Send Password Reset Link (Uses Phone Number)
    public function sendResetLink(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $formattedPhone = $this->formatPhone($request->phone);
        $customer = Customer::where('phone', $formattedPhone)->first();
        
        if (!$customer) {
            return response()->json(['message' => 'We cannot find a customer with that phone number.'], 404);
        }

        $token = Str::random(60);

        // Store token in DB (we use the 'email' column to store the phone number to reuse Laravel's default table)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $customer->phone], 
            [
                'token' => Hash::make($token),
                'created_at' => Carbon::now()
            ]
        );

        // Log the link so you can click it in the terminal/log while testing locally!
        Log::info("Customer Reset Link: " . url("/reset-password/{$token}?phone={$customer->phone}"));

        return response()->json([
            'message' => 'Password reset request generated successfully! Proceeding to reset.',
            'reset_url' => url("/reset-password/{$token}?phone={$customer->phone}")
        ]);
    }

    // 4. Process Password Reset (Uses Phone Number)
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'phone' => 'required|string',
            'password' => 'required|min:8|confirmed',
        ]);

        $formattedPhone = $this->formatPhone($request->phone);
        $customer = Customer::where('phone', $formattedPhone)->first();

        if (!$customer) {
            return response()->json(['message' => 'Customer account not found.'], 404);
        }

        // Check reset record
        $record = DB::table('password_reset_tokens')->where('email', $customer->phone)->first();

        if (!$record || Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            if ($record) DB::table('password_reset_tokens')->where('email', $customer->phone)->delete();
            return response()->json(['message' => 'Invalid or expired reset token.'], 400);
        }

        // Verify token matches
        if (!Hash::check($request->token, $record->token)) {
            return response()->json(['message' => 'Invalid reset token.'], 400);
        }

        // Update password
        $customer->password = Hash::make($request->password);
        $customer->setRememberToken(Str::random(60));
        $customer->save();

        // Delete used token
        DB::table('password_reset_tokens')->where('email', $customer->phone)->delete();

        return response()->json(['message' => 'Password has been reset successfully!']);
    }
}