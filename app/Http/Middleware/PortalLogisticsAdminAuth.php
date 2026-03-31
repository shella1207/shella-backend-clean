<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Token;

// Aziz: custom middleware for Admin authentication in Portal Logistics API - handles Passport tokens for Admin model 🔐
class PortalLogisticsAdminAuth
{
    /**
     * Handle an incoming request.
     * Aziz: authenticate Admin users via Passport tokens - decode JWT and find admin 🎫
     */
    public function handle(Request $request, Closure $next)
    {
        // Aziz: TEST - make sure middleware is being called 🧪
        \Log::info('PortalLogisticsAdminAuth: MIDDLEWARE CALLED', [
            'url' => $request->fullUrl(),
            'method' => $request->method()
        ]);
        
        $bearerToken = $request->bearerToken();

        // Aziz: debug logging - see what token we're getting 🔍
        \Log::debug('PortalLogisticsAdminAuth: Token received', [
            'has_token' => !empty($bearerToken),
            'token_preview' => $bearerToken ? substr($bearerToken, 0, 50) . '...' : null
        ]);

        if (!$bearerToken) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Token is required.',
            ], 401);
        }

        // Aziz: Passport creates JWT tokens - decode and get admin ID from payload 🔍
        if (strpos($bearerToken, '.') !== false) {
            try {
                $parts = explode('.', $bearerToken);
                if (count($parts) === 3) {
                    // Aziz: JWT uses URL-safe base64 encoding - need to handle padding correctly 🔧
                    $payloadJson = base64_decode(strtr($parts[1], '-_', '+/'));
                    $payload = json_decode($payloadJson, true);
                    $adminId = $payload['sub'] ?? null;
                    $exp = $payload['exp'] ?? null;

                    // Aziz: check if token is expired - no expired tokens allowed ⏰
                    if ($exp && $exp < time()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Token expired',
                        ], 401);
                    }

                    if ($adminId) {
                        // Aziz: find Admin user by ID - use the Admin model 🎯
                        $admin = \App\Models\Admin::find($adminId);
                        
                        \Log::debug('PortalLogisticsAdminAuth: Admin lookup', [
                            'admin_id' => $adminId,
                            'admin_found' => $admin ? 'yes' : 'no',
                            'is_logged_in' => $admin ? ($admin->is_logged_in ? 'true' : 'false') : 'N/A'
                        ]);
                        
                        // Aziz: check if admin exists and is logged in - boolean check 🔐
                        if ($admin && $admin->is_logged_in) {
                            // Aziz: set admin in api guard - proper authentication 🔐
                            Auth::guard('api')->setUser($admin);
                            Auth::setUser($admin);
                            $request->setUserResolver(function () use ($admin) {
                                return $admin;
                            });
                            \Log::debug('PortalLogisticsAdminAuth: Admin authenticated successfully');
                            return $next($request);
                        } else {
                            \Log::debug('PortalLogisticsAdminAuth: Admin authentication failed', [
                                'admin_exists' => $admin ? 'yes' : 'no',
                                'is_logged_in_value' => $admin ? $admin->is_logged_in : 'N/A'
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Aziz: token parsing failed - log and return error 📝
                \Log::debug('PortalLogisticsAdminAuth: Token parsing failed', [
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
                // Aziz: manually find admin since Passport might not resolve Admin model correctly 🎯
                $adminId = $passportToken->user_id;
                $admin = \App\Models\Admin::find($adminId);
                if ($admin && $admin->is_logged_in) {
                    Auth::guard('api')->setUser($admin);
                    Auth::setUser($admin);
                    $request->setUserResolver(function () use ($admin) {
                        return $admin;
                    });
                    return $next($request);
                }
            }
        } catch (\Exception $e) {
            \Log::debug('PortalLogisticsAdminAuth: Passport token lookup failed', [
                'error' => $e->getMessage()
            ]);
        }

        // Aziz: log why authentication failed - debugging purposes 🔍
        \Log::debug('PortalLogisticsAdminAuth: Authentication failed - no valid token found');
        
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Invalid token.',
        ], 401);
    }
}

