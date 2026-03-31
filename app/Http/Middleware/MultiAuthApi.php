<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\Token;
use App\Models\DeliveryMan;

class MultiAuthApi
{
    public function handle(Request $request, Closure $next)
    {
        // Try Passport authentication first (for users)
        if ($request->bearerToken()) {
            $token = $request->bearerToken();
            
            // Check if it's a JWT token (has dots) or Passport token (no dots)
            if (strpos($token, '.') !== false) {
                // It's a JWT token - validate it directly
                try {
                    $payload = json_decode(base64_decode(explode('.', $token)[1]), true);
                    $userId = $payload['sub'] ?? null;
                    $exp = $payload['exp'] ?? null;
                    
                    // Check if token is expired
                    if ($exp && $exp < time()) {
                        return response()->json([
                            'error' => 'Token expired',
                            'message' => 'Authentication token has expired'
                        ], 401);
                    }
                    
                    if ($userId) {
                        $user = \App\Models\User::find($userId);
                        if ($user && $user->status) {
                            Auth::guard('api')->setUser($user);
                            Auth::setUser($user);
                            return $next($request);
                        }
                    }
                } catch (\Exception $e) {
                    // JWT parsing failed, continue to other methods
                }
            } else {
                // It's a Laravel Passport token - use it directly
                $passportToken = Token::where('id', $token)
                    ->where('revoked', false)
                    ->first();
                
                if ($passportToken) {
                    Auth::guard('api')->setUser($passportToken->user);
                    Auth::setUser($passportToken->user);
                    return $next($request);
                }
            }
        }
        
        // Try Delivery Man token authentication
        if ($request->header('X-Deliveryman-Token')) {
            $token = $request->header('X-Deliveryman-Token');
            $dm = DeliveryMan::where('auth_token', $token)
                ->where('status', 1)
                ->first();

            if ($dm) {
                Auth::guard('deliveryman')->setUser($dm);
                return $next($request);
            }
        }

        // Neither authentication succeeded
        return response()->json([
            'error' => 'Unauthenticated',
            'message' => 'Invalid or missing authentication token',
            'auth_attempts' => [
                'passport' => isset($passportToken),
                'dm_token' => $request->has('token')
            ]
        ], 401);
    }
}