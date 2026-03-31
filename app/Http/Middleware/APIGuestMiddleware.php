<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
class APIGuestMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // If guest_id is provided, allow as guest user
        if ($request->guest_id) {
            return $next($request);
        }
        
        $authHeader = $request->header('Authorization');
        
        // CRITICAL FIX: Extract token manually if bearerToken() fails
        // Sometimes Laravel's bearerToken() fails if header format is slightly off
        $bearerToken = $request->bearerToken();
        if (!$bearerToken && $authHeader) {
            // Try manual extraction: "Bearer TOKEN" or "bearer TOKEN"
            if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
                $bearerToken = trim($matches[1]);
                \Log::debug('APIGuestMiddleware: Manually extracted token from Authorization header', [
                    'uri' => $request->path(),
                    'token_preview' => substr($bearerToken, 0, 30) . '...'
                ]);
            }
        }
        
        // Log detailed auth debugging - especially for customer/info endpoint
        $shouldLog = $request->is('api/v1/customer/info') || $request->is('api/qidha-wallet/*');
        if ($shouldLog) {
            \Log::info('APIGuestMiddleware: Auth check for critical endpoint', [
                'uri' => $request->path(),
                'method' => $request->method(),
                'has_authorization_header' => !empty($authHeader),
                'authorization_full_length' => $authHeader ? strlen($authHeader) : 0,
                'authorization_preview' => $authHeader ? substr($authHeader, 0, 100) . '...' : null,
                'bearer_token_exists' => !empty($bearerToken),
                'bearer_token_preview' => $bearerToken ? substr($bearerToken, 0, 30) . '...' : null,
                'all_headers' => array_keys($request->headers->all()),
                'ip' => $request->ip(),
                'user_agent' => substr($request->userAgent(), 0, 50) ?? null
            ]);
        }
        
        // If no auth header, allow as guest user
        if (!$authHeader || str_contains($authHeader, 'null')) {
            \Log::debug('APIGuestMiddleware: No auth header or contains null - allowing as guest', [
                'has_header' => !empty($authHeader),
                'header_value' => $authHeader ? substr($authHeader, 0, 20) . '...' : null,
                'uri' => $request->path()
            ]);
            return $next($request);
        }
        
        try {
            // Use manually extracted token if available (from fix above)
            // Otherwise fall back to bearerToken() method
            if (empty($bearerToken)) {
                $bearerToken = $request->bearerToken();
            }
            
            \Log::debug('APIGuestMiddleware: Processing token', [
                'has_token' => !empty($bearerToken),
                'token_preview' => $bearerToken ? substr($bearerToken, 0, 30) . '...' : null,
                'uri' => $request->path(),
                'auth_header_exists' => !empty($authHeader),
                'auth_header_length' => $authHeader ? strlen($authHeader) : 0
            ]);
            
            if ($bearerToken) {
                // Check if it's a JWT token (has dots) or Passport token (no dots)
                if (strpos($bearerToken, '.') !== false) {
                    // It's a JWT token - validate it directly
                    try {
                        $payload = json_decode(base64_decode(explode('.', $bearerToken)[1]), true);
                        $userId = $payload['sub'] ?? null;
                        $exp = $payload['exp'] ?? null;
                        
                        \Log::debug('APIGuestMiddleware: JWT token parsed', [
                            'user_id' => $userId,
                            'exp' => $exp,
                            'expired' => $exp && $exp < time(),
                            'uri' => $request->path()
                        ]);
                        
                        // Check if token is expired
                        if ($exp && $exp < time()) {
                            \Log::debug('APIGuestMiddleware: JWT token expired', ['exp' => $exp, 'now' => time()]);
                            return $next($request); // Allow as guest instead of returning 401
                        }
                        
                        if ($userId) {
                            $user = \App\Models\User::find($userId);
                            if ($user && $user->status) {
                                \Log::info('APIGuestMiddleware: User authenticated via JWT', ['user_id' => $user->id]);
                                // Manually set the user in the auth guard
                                auth('api')->setUser($user);
                                Auth::setUser($user);
                                $request->merge(['user' => $user]);
                                // Set the user resolver so $request->user() works - THIS IS CRITICAL
                                $request->setUserResolver(function () use ($user) {
                                    return $user;
                                });
                                return $next($request);
                            } else {
                                \Log::debug('APIGuestMiddleware: User not found or inactive', ['user_id' => $userId]);
                            }
                        }
                    } catch (\Exception $e) {
                        // JWT parsing failed, log and continue as guest
                        \Log::debug('APIGuestMiddleware: JWT parsing failed', ['error' => $e->getMessage()]);
                    }
                } else {
                    // It's a Laravel Passport token - use it directly
                    $passportToken = \Laravel\Passport\Token::where('id', $bearerToken)
                        ->where('revoked', false)
                        ->where('expires_at', '>', now())
                        ->first();
                    
                    if ($passportToken && $passportToken->user) {
                        $user = $passportToken->user;
                        \Log::info('APIGuestMiddleware: User authenticated via Passport token', ['user_id' => $user->id]);
                        // Manually set the user in the auth guard
                        auth('api')->setUser($user);
                        Auth::setUser($user);
                        $request->merge(['user' => $user]);
                        // Set the user resolver so $request->user() works
                        $request->setUserResolver(function () use ($user) {
                            return $user;
                        });
                        return $next($request);
                    }
                }
            }
            
            // Try the standard Passport authentication as fallback
            if (auth('api')->check()) {
                $user = auth('api')->user();
                \Log::info('APIGuestMiddleware: User authenticated via auth(api)->check()', ['user_id' => $user->id]);
                $request->merge(['user' => $user]);
                // Set the user resolver so $request->user() works
                $request->setUserResolver(function () use ($user) {
                    return $user;
                });
                return $next($request);
            }
        } catch (\Exception $e) {
            if (!str_contains($e->getMessage(), 'null')) {
                \Log::debug('Authentication error: ' . $e->getMessage());
            }
        }
        
        // If all authentication attempts failed, allow as guest user
        return $next($request);
    }
}
