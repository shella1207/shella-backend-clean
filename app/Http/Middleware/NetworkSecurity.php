<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Services\SecurityMonitoringService;
use App\Services\IntrusionDetectionService;

/**
 * NetworkSecurity Middleware
 *
 * Network-level security controls
 * Implements NASA-level network protection
 */
class NetworkSecurity
{
    private SecurityMonitoringService $securityService;
    private IntrusionDetectionService $intrusionService;

    public function __construct(
        SecurityMonitoringService $securityService,
        IntrusionDetectionService $intrusionService
    ) {
        $this->securityService = $securityService;
        $this->intrusionService = $intrusionService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();

        // Skip for API routes to maintain compatibility
        if ($request->is('api/*')) {
            return $next($request);
        }

        // Check if IP is blocked
        if ($this->intrusionService->isIPBlocked($ipAddress)) {
            $this->securityService->logSecurityEvent('blocked_ip_access_attempt', [
                'ip_address' => $ipAddress,
                'url' => $request->fullUrl(),
                'user_agent' => $userAgent
            ]);

            return response('Access Denied', 403);
        }

        // Check IP whitelist/blacklist (disabled for production compatibility)
        // $ipCheck = $this->checkIPAccess($ipAddress);
        // if (!$ipCheck['allowed']) {
        //     $this->securityService->logSecurityEvent('ip_access_denied', [
        //         'ip_address' => $ipAddress,
        //         'reason' => $ipCheck['reason'],
        //         'url' => $request->fullUrl()
        //     ]);

        //     return response('Access Denied', 403);
        // }

        // Check rate limiting (disabled for production compatibility)
        // $rateLimitCheck = $this->checkRateLimit($ipAddress);
        // if (!$rateLimitCheck['allowed']) {
        //     $this->securityService->logSecurityEvent('rate_limit_exceeded', [
        //         'ip_address' => $ipAddress,
        //         'request_count' => $rateLimitCheck['request_count'],
        //         'limit' => $rateLimitCheck['limit'],
        //         'window' => $rateLimitCheck['window']
        //     ]);

        //     return response('Too Many Requests', 429);
        // }

        // Run intrusion detection
        $threatAnalysis = $this->intrusionService->analyzeRequest($request);
        if ($threatAnalysis['threats_detected'] > 0) {
            $this->securityService->logSecurityEvent('threats_detected_in_request', [
                'ip_address' => $ipAddress,
                'threats_detected' => $threatAnalysis['threats_detected'],
                'threat_level' => $threatAnalysis['threat_level'],
                'url' => $request->fullUrl()
            ]);
        }

        return $next($request);
    }

    /**
     * Check IP access against whitelist/blacklist
     */
    private function checkIPAccess(string $ipAddress): array
    {
        // Get configuration
        $allowedIPs = config('security.network.allowed_ips', '127.0.0.1,::1');
        $blockedIPs = config('security.network.blocked_ips', '');

        // Check blacklist first
        if (!empty($blockedIPs)) {
            $blockedIPArray = array_map('trim', explode(',', $blockedIPs));
            if (in_array($ipAddress, $blockedIPArray)) {
                return [
                    'allowed' => false,
                    'reason' => 'IP is in blacklist'
                ];
            }
        }

        // Check whitelist if configured
        if (!empty($allowedIPs) && $allowedIPs !== '*') {
            $allowedIPArray = array_map('trim', explode(',', $allowedIPs));
            if (!in_array($ipAddress, $allowedIPArray)) {
                return [
                    'allowed' => false,
                    'reason' => 'IP not in whitelist'
                ];
            }
        }

        return [
            'allowed' => true,
            'reason' => 'IP access granted'
        ];
    }

    /**
     * Check rate limiting
     */
    private function checkRateLimit(string $ipAddress): array
    {
        $enabled = config('security.network.rate_limiting.enabled', true);
        if (!$enabled) {
            return [
                'allowed' => true,
                'request_count' => 0,
                'limit' => 0,
                'window' => 0
            ];
        }

        $maxRequests = config('security.network.rate_limiting.max_requests', 100);
        $window = config('security.network.rate_limiting.window', 60); // seconds

        $cacheKey = 'rate_limit_' . $ipAddress;
        $requestCount = Cache::get($cacheKey, 0);

        // Increment request count
        Cache::put($cacheKey, $requestCount + 1, $window);

        if ($requestCount >= $maxRequests) {
            return [
                'allowed' => false,
                'request_count' => $requestCount,
                'limit' => $maxRequests,
                'window' => $window
            ];
        }

        return [
            'allowed' => true,
            'request_count' => $requestCount,
            'limit' => $maxRequests,
            'window' => $window
        ];
    }
}
