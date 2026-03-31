<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\DevAccount;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

/**
 * DevLoginController
 * 
 * Handles authentication for the developer dashboard
 * Uses the devaccount table for authentication
 */
class DevLoginController extends Controller
{
    /**
     * Show the developer login form
     */
    public function showLoginForm()
    {
        // Check if already logged in
        if (Auth::guard('dev')->check()) {
            return redirect()->route('developer.dashboard');
        }

        return view('dev.auth.login');
    }

    /**
     * Handle developer login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required|min:6',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        // Find the developer account by email or username
        $devAccount = DevAccount::where(function($query) use ($credentials) {
                $query->where('email', $credentials['email'])
                      ->orWhere('username', $credentials['email']);
            })
            ->where('is_active', true)
            ->first();

        if (!$devAccount) {
            Log::warning('Developer login attempt with invalid credentials', [
                'email_or_username' => $credentials['email'],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            return redirect()->back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Invalid credentials or account inactive.']);
        }

        // Check password
        if (!Hash::check($credentials['password'], $devAccount->password)) {
            Log::warning('Developer login attempt with invalid password', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            return redirect()->back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['password' => 'Invalid credentials.']);
        }

        // Login the developer
        Auth::guard('dev')->login($devAccount, $remember);

        // Update last login
        $devAccount->updateLastLogin();

        Log::info('Developer logged in successfully', [
            'developer_id' => $devAccount->id,
            'email' => $devAccount->email,
            'role' => $devAccount->role,
            'ip' => $request->ip()
        ]);

        // Redirect to intended page or dashboard
        return redirect()->intended(route('developer.dashboard'))
            ->with('success', 'Welcome back, ' . $devAccount->first_name . '!');
    }

    /**
     * Handle developer logout
     */
    public function logout(Request $request)
    {
        $devAccount = Auth::guard('dev')->user();
        
        if ($devAccount) {
            Log::info('Developer logged out', [
                'developer_id' => $devAccount->id,
                'email' => $devAccount->email,
                'ip' => $request->ip()
            ]);
        }

        Auth::guard('dev')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dev.login')
            ->with('success', 'You have been logged out successfully.');
    }

    /**
     * Show developer profile
     */
    public function profile()
    {
        $developer = Auth::guard('dev')->user();
        return view('dev.profile', compact('developer'));
    }

    /**
     * Update developer profile
     */
    public function updateProfile(Request $request)
    {
        $developer = Auth::guard('dev')->user();
        
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:devaccount,email,' . $developer->id,
            'current_password' => 'required_with:password',
            'password' => 'nullable|min:6|confirmed',
        ]);

        // Verify current password if changing password
        if ($request->filled('password')) {
            if (!Hash::check($request->current_password, $developer->password)) {
                return redirect()->back()
                    ->withErrors(['current_password' => 'Current password is incorrect.']);
            }
        }

        $updateData = [
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $developer->update($updateData);

        Log::info('Developer profile updated', [
            'developer_id' => $developer->id,
            'email' => $developer->email
        ]);

        return redirect()->back()
            ->with('success', 'Profile updated successfully.');
    }
}
