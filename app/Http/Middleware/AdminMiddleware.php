<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\CentralLogics\Helpers;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if(Auth::guard('admin')->user() && Auth::guard('admin')->user()->is_logged_in == 0){
            auth()->guard('admin')->logout();
        }
        if (Auth::guard('admin')->check()) {
            return $next($request);
        }
        try {
            $login_url = Helpers::get_login_url('admin_login_url');
            if ($login_url) {
                return redirect(route('login', ['login_url' => $login_url]));
            }
        } catch (\Exception $e) {}
        return redirect(url('/'));
    }
}
