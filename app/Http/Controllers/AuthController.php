<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // 1. Validate the form inputs
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        // 2. Attempt to log in using Laravel's session-based Auth
        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // 3. Check if account is active (Assuming is_active exists)
            if (isset($user->is_active) && ! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => ['Your account has been deactivated.'],
                ]);
            }

            // 4. Regenerate the session to protect against session fixation
            $request->session()->regenerate();

            // 5. Redirect straight to the Blade dashboard
            return redirect()->intended('/admin');
        }

        // 6. If authentication fails, redirect back to the form with an error
        return back()->withErrors([
            'email' => 'The provided credentials are incorrect.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        // Log the user out of the web session
        Auth::logout();

        // Invalidate the session and clear the CSRF token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Redirect back to the staff login page
        return redirect('/staff/login');
    }

    public function me(Request $request)
    {
        // Retained just in case you have any remaining API/Ajax calls needing this data
        $user = $request->user()->load(['branch']);
        
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'branch_id' => $user->branch_id,
            'branch_name' => $user->branch ? $user->branch->name : null,
        ]);
    }
}