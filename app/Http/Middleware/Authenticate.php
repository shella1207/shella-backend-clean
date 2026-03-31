<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    /**
     * Handle unauthenticated requests.
     * PHASE 5 FIX: Return proper 401 JSON for API routes instead of redirecting 🔥
     */
    protected function unauthenticated($request, array $guards)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            throw new \Illuminate\Auth\AuthenticationException(
                'Unauthenticated.',
                $guards,
                $this->redirectTo($request)
            );
        }
        
        return parent::unauthenticated($request, $guards);
    }
    
    protected function redirectTo($request)
    {
        if($request->is('api/*')) {
            // Return null to prevent redirect, let exception handler return JSON
            return null;
        }
        else if ($request->is('admin/*') || $request->is('vendor/*'))
        {
            return route('home');
            // return route('admin.auth.login');
        }
        // else if ($request->is('vendor/*'))
        // {
        //     return route('vendor.auth.login');
        // }
        else
        {
            return route('home');
        }
    }
}
