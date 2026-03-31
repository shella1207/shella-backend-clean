<?php

namespace App\Http\Middleware;
use Closure;
use Illuminate\Support\Facades\App;

class LocalizationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // Check header request and determine localizaton
        $local = ($request->hasHeader('X-localization')) ? (strlen($request->header('X-localization'))>0?$request->header('X-localization'): 'en'): 'en';

        // Check session for language preference (for admin panel)
        if ($request->is('admin*') && session()->has('local')) {
            $local = session()->get('local');
        } elseif ($request->is('vendor-panel*') && session()->has('vendor_local')) {
            $local = session()->get('vendor_local');
        } elseif (session()->has('landing_local')) {
            $local = session()->get('landing_local');
        }

        // set laravel localization
        App::setLocale($local);
        // continue request
        return $next($request);
    }
}
