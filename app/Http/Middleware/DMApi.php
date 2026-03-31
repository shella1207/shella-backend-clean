<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\DeliveryMan;
use Laravel\Passport\Token;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class DMApi
{
    public function handle(Request $request, Closure $next)
    {
        // Try Passport authentication first (for users)
       
     

        // Try Delivery Man token authentication
        if ($request->header('DeliverymanToken')) {
            $dm = DeliveryMan::where('auth_token', $request->header('DeliverymanToken'))
                ->where('status', 1) // Add any additional checks
                ->first();
       
            if ($dm) {
                auth()->shouldUse('deliveryman');
                Auth::guard('deliveryman')->setUser($dm);
                $request->merge(['user' => $dm]);
               Log::debug('Middleware set user', [
        'user_id' => auth()->id(),
        'guard' => Auth::getDefaultDriver()
    ]);
                return $next($request);
              
            }
        }

        // Neither authentication succeeded
        return response()->json([
            'error' => 'Unauthenticated',
            'auth_attempts' => [
                'passport' => isset($passportToken),
                'dm_token' => $request->header('DeliverymanToken')
            ]
        ], 401);
    }
}