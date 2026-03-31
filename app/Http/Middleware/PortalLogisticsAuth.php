<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Token;

// Aziz: custom middleware for PortalLogistice authentication - Passport tokens need special handling 🔐
class PortalLogisticsAuth
{
    /**
     * Handle an incoming request.
     * Aziz: authenticate PortalLogistice users via Passport tokens - gotta handle JWT tokens properly 🎫
     */
    public function handle(Request $request, Closure $next)
    {
        $bearerToken = $request->bearerToken();

        if (!$bearerToken) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Token is required.',
            ], 401);
        }

        // Aziz: Passport creates JWT tokens - decode and get user ID from payload 🔍
        if (strpos($bearerToken, '.') !== false) {
            try {
                $parts = explode('.', $bearerToken);
                if (count($parts) === 3) {
                    $payload = json_decode(base64_decode($parts[1]), true);
                    $userId = $payload['sub'] ?? null;
                    $exp = $payload['exp'] ?? null;

                    // Aziz: check if token is expired - no expired tokens allowed ⏰
                    if ($exp && $exp < time()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Token expired',
                        ], 401);
                    }

                    if ($userId) {
                        // Find PortalLogisticeUser by ID - users are now in portal_logistice_users table
                        $user = \App\Models\PortalLogisticeUser::find($userId);
                        
                        if ($user && $user->is_active) {
                            // Set user in portal_logistics guard - proper authentication
                            Auth::guard('portal_logistics')->setUser($user);
                            $request->setUserResolver(function () use ($user) {
                                return $user;
                            });
                            return $next($request);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Aziz: token parsing failed - log and return error 📝
                \Log::debug('PortalLogisticsAuth: Token parsing failed', [
                    'error' => $e->getMessage(),
                    'token_preview' => substr($bearerToken, 0, 50)
                ]);
            }
        }

        // Aziz: fallback - try Passport token lookup (for non-JWT tokens) 🔄
        try {
            $passportToken = Token::where('id', $bearerToken)
                ->where('revoked', false)
                ->where('expires_at', '>', now())
                ->first();

            if ($passportToken) {
                // Check if token belongs to PortalLogisticeUser model (users are now in portal_logistice_users)
                $user = $passportToken->user;
                if ($user instanceof \App\Models\PortalLogisticeUser && $user->is_active) {
                    Auth::guard('portal_logistics')->setUser($user);
                    $request->setUserResolver(function () use ($user) {
                        return $user;
                    });
                    return $next($request);
                }
            }
        } catch (\Exception $e) {
            \Log::debug('PortalLogisticsAuth: Passport token lookup failed', [
                'error' => $e->getMessage()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Invalid token.',
        ], 401);
    }
}


