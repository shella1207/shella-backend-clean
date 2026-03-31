<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * DeveloperAuth Middleware
 * 
 * Ensures only authenticated developers can access developer dashboard
 */
class DeveloperAuth
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if developer is authenticated
        if (!Auth::guard('dev')->check()) {
            Log::warning('Unauthorized access attempt to developer dashboard', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl()
            ]);

            return redirect()->route('dev.login')
                ->with('error', 'Please login to access the developer dashboard.');
        }

        // Check if developer account is active
        $developer = Auth::guard('dev')->user();
        if (!$developer->is_active) {
            Auth::guard('dev')->logout();
            
            Log::warning('Inactive developer account attempted access', [
                'developer_id' => $developer->id,
                'email' => $developer->email,
                'ip' => $request->ip()
            ]);

            return redirect()->route('dev.login')
                ->with('error', 'Your account has been deactivated. Please contact an administrator.');
        }

        // Log access for audit trail
        Log::info('Developer dashboard access', [
            'developer_id' => $developer->id,
            'email' => $developer->email,
            'role' => $developer->role,
            'ip' => $request->ip(),
            'url' => $request->fullUrl()
        ]);

        return $next($request);
    }
}

