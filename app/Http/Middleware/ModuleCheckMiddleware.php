<?php

namespace App\Http\Middleware;
use Closure;
use Illuminate\Support\Facades\Config;
use App\Models\Module;
use App\CentralLogics\ModuleHelper;

/**
 * ModuleCheckMiddleware - Validates moduleId header and sets module context
 * 
 * aziz: Special exceptions for Landing Page endpoints (featured=1) that don't require moduleId 🔥
 * Landing Page calls happen before user selects a module, so we allow them through 💀
 */
class ModuleCheckMiddleware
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
        // aziz: Check if this is a featured request (Landing Page) 🔥
        $isFeatured = ($request->query('featured') == '1' || $request->query('featured') === 1);
        
        // aziz: Special case - featured banners endpoint doesn't need moduleId header 🔥
        // It always returns promotional module banners regardless of current module
        if ($request->is('api/v1/banners') && $isFeatured) {
            // Set promotional module for featured banners so controller logic works correctly
            $module = Module::find(ModuleHelper::getPromotionalModuleId());
            if ($module) {
                Config::set('module.current_module_data', $module);
            }
            return $next($request);
        }
        
        // aziz: Special case - featured offers endpoint doesn't need moduleId header 🔥
        // Landing Page calls this before user selects a module, so we allow it through
        if ($request->is('api/v1/offers/active') && $isFeatured) {
            // Set promotional module for featured offers so controller logic works correctly
            $module = Module::find(ModuleHelper::getPromotionalModuleId());
            if ($module) {
                Config::set('module.current_module_data', $module);
            }
            return $next($request);
        }
        
        // Aziz - FIX: Only skip module check for endpoints that truly don't need it
        // Categories, banners, stores, etc. ALL need module filtering!
        $except = [
            'api/v1/customer*', // Customer endpoints (but they still need moduleId for filtering)
            'api/v1/items/reviews/submit', 
            'api/v1/delivery-man/reviews/submit'
        ];

        foreach ($except as $exceptPath) {
            // Handle wildcard patterns with Str::is()
            $pathMatches = false;
            if (str_contains($exceptPath, '*')) {
                $pathMatches = \Illuminate\Support\Str::is($exceptPath, $request->path());
            } else {
                $pathMatches = $request->fullUrlIs($exceptPath) || $request->is($exceptPath);
            }
            
            if ($pathMatches) {
                // Even for excepted paths, if moduleId is provided, set it for filtering
                if($request->hasHeader('moduleId')) {
                    $module = Module::find($request->header('moduleId'));
                    if($module) {
                        Config::set('module.current_module_data', $module);
                    }
                }
                return $next($request);
            }
        }

        // Check header request and determine localizaton
        if(!$request->hasHeader('moduleId'))
        {
            $errors = [];
            array_push($errors, ['code' => 'moduleId', 'message' => translate('messages.module_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $module = Module::find($request->header('moduleId'));
        if(!$module) {
            $errors = [];
            array_push($errors, ['code' => 'moduleId', 'message' => translate('messages.not_found')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        Config::set('module.current_module_data', $module);
        return $next($request);
    }
}
