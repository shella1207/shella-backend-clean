<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use App\Services\SecurityMonitoringService;

/**
 * SessionSecurity Middleware
 *
 * Enhanced session security middleware
 * Implements NASA-level session protection
 */
class SessionSecurity
{
    private SecurityMonitoringService $securityService;

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip for API routes to maintain compatibility
        if ($request->is('api/*')) {
            return $next($request);
        }

        // Check for session hijacking attempts
        $this->checkSessionHijacking($request);

        // Regenerate session ID periodically for security
        $this->regenerateSessionIfNeeded($request);

        // Set secure session attributes
        $this->setSecureSessionAttributes($request);

        // Log session activity
        $this->logSessionActivity($request);

        return $next($request);
    }

    /**
     * Check for potential session hijacking
     */
    private function checkSessionHijacking(Request $request): void
    {
        $userAgent = $request->userAgent();
        $ipAddress = $request->ip();
        $sessionId = Session::getId();

        // Get stored session fingerprint
        $fingerprint = Session::get('session_fingerprint');

        if ($fingerprint) {
            $currentFingerprint = $this->generateSessionFingerprint($userAgent, $ipAddress);

            if ($fingerprint !== $currentFingerprint) {
                $this->securityService->logSecurityEvent('potential_session_hijacking', [
                    'session_id' => $sessionId,
                    'stored_fingerprint' => $fingerprint,
                    'current_fingerprint' => $currentFingerprint,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent
                ]);

                // Invalidate session for security
                Session::invalidate();
                Session::regenerate();

                Log::warning('Session hijacking attempt detected - session invalidated', [
                    'session_id' => $sessionId,
                    'ip_address' => $ipAddress
                ]);
            }
        } else {
            // Store new session fingerprint
            Session::put('session_fingerprint', $this->generateSessionFingerprint($userAgent, $ipAddress));
        }
    }

    /**
     * Regenerate session ID periodically
     */
    private function regenerateSessionIfNeeded(Request $request): void
    {
        $lastRegeneration = Session::get('last_regeneration');
        $regenerationInterval = config('security.session.regeneration_interval', 300); // 5 minutes

        if (!$lastRegeneration || now()->diffInSeconds($lastRegeneration) > $regenerationInterval) {
            Session::regenerate();
            Session::put('last_regeneration', now());

            $this->securityService->logSecurityEvent('session_regenerated', [
                'session_id' => Session::getId(),
                'user_id' => Auth::id(),
                'ip_address' => $request->ip()
            ]);
        }
    }

    /**
     * Set secure session attributes
     */
    private function setSecureSessionAttributes(Request $request): void
    {
        // Set session attributes for security
        Session::put('created_at', Session::get('created_at', now()));
        Session::put('last_activity', now());
        Session::put('ip_address', $request->ip());
        Session::put('user_agent', $request->userAgent());
    }

    /**
     * Log session activity
     */
    private function logSessionActivity(Request $request): void
    {
        if (Auth::check()) {
            $this->securityService->logSecurityEvent('session_activity', [
                'session_id' => Session::getId(),
                'user_id' => Auth::id(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'method' => $request->method()
            ]);
        }
    }

    /**
     * Generate session fingerprint
     */
    private function generateSessionFingerprint(string $userAgent, string $ipAddress): string
    {
        return hash('sha256', $userAgent . $ipAddress . config('app.key'));
    }
}
