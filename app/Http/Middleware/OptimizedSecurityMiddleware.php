<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\SecurityMonitoringService;
use App\Services\IntrusionDetectionService;

/**
 * Optimized Security Middleware
 * 
 * Combines all security checks efficiently to minimize performance impact
 * while maintaining NASA-level security standards.
 */
class OptimizedSecurityMiddleware
{
    private SecurityMonitoringService $securityService;
    private IntrusionDetectionService $intrusionService;
    
    // Cache security checks for performance
    private const SECURITY_CACHE_TTL = 300; // 5 minutes
    private const THREAT_CACHE_TTL = 60;    // 1 minute
    
    public function __construct(
        SecurityMonitoringService $securityService,
        IntrusionDetectionService $intrusionService
    ) {
        $this->securityService = $securityService;
        $this->intrusionService = $intrusionService;
    }

    /**
     * Handle an incoming request with optimized security checks
     */
    public function handle(Request $request, Closure $next)
    {
        $startTime = microtime(true);
        $clientIP = $request->ip();
        
        // 1. Fast IP-based checks (cached)
        if ($this->isIPBlocked($clientIP)) {
            return $this->blockedResponse($clientIP, 'IP blocked');
        }
        
        // 2. Rate limiting check (cached)
        if ($this->isRateLimited($request)) {
            return $this->rateLimitedResponse($request);
        }
        
        // 3. Optimized input validation (only for POST/PUT/PATCH)
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            $validationResult = $this->validateInput($request);
            if (!$validationResult['valid']) {
                return $this->invalidInputResponse($validationResult['threats']);
            }
        }
        
        // 4. Security monitoring (async)
        $this->logSecurityEvent($request, $startTime);
        
        $response = $next($request);
        
        // 5. Response security headers
        $this->addSecurityHeaders($response);
        
        // 6. Performance monitoring
        $this->logPerformanceMetrics($request, $response, $startTime);
        
        return $response;
    }

    /**
     * Check if IP is blocked (cached)
     */
    private function isIPBlocked(string $ip): bool
    {
        $cacheKey = "blocked_ip_{$ip}";
        
        return Cache::remember($cacheKey, self::THREAT_CACHE_TTL, function () use ($ip) {
            // Check against blocked IPs list
            $blockedIPs = config('security.blocked_ips', []);
            return in_array($ip, $blockedIPs) || $this->isInBlockedRange($ip);
        });
    }

    /**
     * Check rate limiting (cached)
     */
    private function isRateLimited(Request $request): bool
    {
        $clientIP = $request->ip();
        $endpoint = $request->path();
        $cacheKey = "rate_limit_{$clientIP}_{$endpoint}";
        
        $requests = Cache::increment($cacheKey);
        
        // Set TTL for rate limit window
        if ($requests === 1) {
            Cache::put($cacheKey, 1, 60); // 1 minute window
        }
        
        $maxRequests = $this->getMaxRequestsForEndpoint($endpoint);
        
        return $requests > $maxRequests;
    }

    /**
     * Optimized input validation
     */
    private function validateInput(Request $request): array
    {
        $input = $request->all();
        $threats = [];
        
        // Fast pattern matching for common threats
        $threatPatterns = [
            'sql_injection' => [
                '/union\s+select/i',
                '/drop\s+table/i',
                '/insert\s+into/i',
                '/delete\s+from/i',
                '/update\s+set/i',
                '/exec\s*\(/i',
                '/eval\s*\(/i'
            ],
            'xss_attack' => [
                '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i',
                '/javascript:/i',
                '/on\w+\s*=/i',
                '/vbscript:/i'
            ],
            'path_traversal' => [
                '/\.\.\//',
                '/\.\.\\/',
                '/%2e%2e%2f/',
                '/%2e%2e%5c/'
            ]
        ];
        
        foreach ($threatPatterns as $threatType => $patterns) {
            foreach ($patterns as $pattern) {
                if ($this->containsThreatPattern($input, $pattern)) {
                    $threats[] = [
                        'type' => $threatType,
                        'pattern' => $pattern,
                        'severity' => 'high'
                    ];
                }
            }
        }
        
        return [
            'valid' => empty($threats),
            'threats' => $threats
        ];
    }

    /**
     * Check if input contains threat pattern
     */
    private function containsThreatPattern(array $input, string $pattern): bool
    {
        foreach ($input as $key => $value) {
            if (is_string($value) && preg_match($pattern, $value)) {
                return true;
            }
            
            if (is_array($value) && $this->containsThreatPattern($value, $pattern)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Get max requests for endpoint
     */
    private function getMaxRequestsForEndpoint(string $endpoint): int
    {
        $limits = [
            'api/auth/*' => 5,      // 5 requests per minute for auth
            'api/admin/*' => 10,    // 10 requests per minute for admin
            'api/*' => 100,         // 100 requests per minute for general API
            'default' => 60         // 60 requests per minute default
        ];
        
        foreach ($limits as $pattern => $limit) {
            if (fnmatch($pattern, $endpoint)) {
                return $limit;
            }
        }
        
        return $limits['default'];
    }

    /**
     * Log security event asynchronously
     */
    private function logSecurityEvent(Request $request, float $startTime): void
    {
        // Use queue for non-blocking logging
        dispatch(function () use ($request, $startTime) {
            $this->securityService->logSecurityEvent('request_received', [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'execution_time' => microtime(true) - $startTime
            ]);
        })->onQueue('security');
    }

    /**
     * Add security headers to response
     */
    private function addSecurityHeaders($response): void
    {
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';");
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    /**
     * Log performance metrics
     */
    private function logPerformanceMetrics(Request $request, $response, float $startTime): void
    {
        $executionTime = microtime(true) - $startTime;
        
        // Only log if execution time is significant
        if ($executionTime > 0.5) { // 500ms threshold
            Log::channel('performance')->info('Slow request detected', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'execution_time' => $executionTime,
                'memory_usage' => memory_get_usage(true),
                'ip' => $request->ip()
            ]);
        }
    }

    /**
     * Check if IP is in blocked range
     */
    private function isInBlockedRange(string $ip): bool
    {
        $blockedRanges = config('security.blocked_ip_ranges', []);
        
        foreach ($blockedRanges as $range) {
            if ($this->ipInRange($ip, $range)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if IP is in range
     */
    private function ipInRange(string $ip, string $range): bool
    {
        if (strpos($range, '/') !== false) {
            // CIDR notation
            return $this->ipInCIDR($ip, $range);
        }
        
        return $ip === $range;
    }

    /**
     * Check if IP is in CIDR range
     */
    private function ipInCIDR(string $ip, string $cidr): bool
    {
        list($subnet, $mask) = explode('/', $cidr);
        
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $maskLong = -1 << (32 - $mask);
        
        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }

    /**
     * Response for blocked IP
     */
    private function blockedResponse(string $ip, string $reason)
    {
        Log::warning("Blocked request from IP: {$ip}, Reason: {$reason}");
        
        return response()->json([
            'error' => 'Access denied',
            'message' => 'Your IP address has been blocked due to suspicious activity.'
        ], 403);
    }

    /**
     * Response for rate limited request
     */
    private function rateLimitedResponse(Request $request)
    {
        Log::warning("Rate limited request from IP: " . $request->ip());
        
        return response()->json([
            'error' => 'Rate limit exceeded',
            'message' => 'Too many requests. Please try again later.'
        ], 429);
    }

    /**
     * Response for invalid input
     */
    private function invalidInputResponse(array $threats)
    {
        Log::warning("Invalid input detected", ['threats' => $threats]);
        
        return response()->json([
            'error' => 'Invalid input',
            'message' => 'The request contains potentially malicious content.'
        ], 400);
    }
}
