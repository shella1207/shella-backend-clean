<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Illuminate\Auth\AuthenticationException;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
   public function register()
{
    // PHASE 5 FIX: Handle AuthenticationException specifically for API routes 🔥
    // SILENT AUTH FALLBACK: cm-firebase-token endpoint returns 200 OK instead of 401
    $this->renderable(function (AuthenticationException $e, $request) {
        // Check if this is the Firebase token endpoint - use silent fallback
        if ($request->is('api/v1/customer/cm-firebase-token') || 
            $request->routeIs('api.customer.cm-firebase-token') ||
            str_contains($request->path(), 'cm-firebase-token')) {
            
            // Log silent auth failure to dedicated channel
            Log::channel('auth_fallback')->info('Silent auth failure for Firebase token endpoint', [
                'endpoint' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'token_preview' => $request->bearerToken() ? substr($request->bearerToken(), 0, 20) . '...' : 'none',
                'guards' => $e->guards() ?? [],
                'timestamp' => now()->toIso8601String(),
            ]);
            
            // Return 200 OK with success: false to prevent app logout
            return response()->json([
                'success' => false,
                'message' => 'auth_deferred',
                'code' => 'auth-001'
            ], 200);
        }
        
        // Standard 401 for all other API routes
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Authentication token is required',
                'code' => 'auth-001'
            ], 401);
        }
    });
    
    // Aziz - Handle API routes to always return JSON errors (not HTML error pages)
    $this->renderable(function (Throwable $e, $request) {
        // Check if this is an API request
        if ($request->is('api/*') || $request->expectsJson()) {
            Log::error('API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => app()->environment('production') 
                    ? 'An error occurred while processing your request' 
                    : $e->getMessage(),
                'error' => app()->environment('production') 
                    ? 'Internal server error' 
                    : [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]
            ], $this->isHttpException($e) ? $e->getStatusCode() : 500);
        }
    });
    
    $this->renderable(function (AccessDeniedHttpException $e, $request) {
        Log::error('Broadcast auth denied', [
            'user_id' => auth()->id(),
            'channel' => $request->input('channel_name'),
            'error' => $e->getMessage() ?: 'Channel authorization failed'
        ]);
        
        return response()->json([
            'error' => 'channel_denied',
            'message' => 'You are not authorized for this channel',
            'debug' => [
                'user_id' => auth()->id(),
                'channel_id' => last(explode('.', $request->channel_name))
            ]
        ], 403);
    });
}
}
