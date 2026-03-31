<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\CentralLogics\Helpers;

/**
 * WalletSecurityMiddleware
 * 
 * Middleware for securing wallet-related API endpoints
 * Implements additional security checks for wallet operations
 */
class WalletSecurityMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            // Check if user is authenticated
            if (!Auth::check()) {
                return response()->json([
                    'errors' => [['code' => 'unauthorized', 'message' => 'Authentication required']]
                ], 401);
            }

            $user = Auth::user();
            
            // Log wallet access for security monitoring
            Log::info('Wallet access attempt', [
                'user_id' => $user->id,
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            // Additional security checks can be added here
            // For example: rate limiting, IP whitelisting, etc.

            return $next($request);

        } catch (\Exception $e) {
            Log::error('Wallet security middleware error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => Auth::id(),
                'endpoint' => $request->path()
            ]);

            return response()->json([
                'errors' => [['code' => 'security_error', 'message' => 'Security check failed']]
            ], 500);
        }
    }
}

