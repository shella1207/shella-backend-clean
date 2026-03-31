<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Carbon\Carbon;

/**
 * IntrusionDetectionService
 *
 * Real-time intrusion detection and threat response
 * Implements NASA-level threat detection
 */
class IntrusionDetectionService
{
    private SecurityMonitoringService $securityService;
    private const THREAT_CACHE_PREFIX = 'threat_';
    private const IP_BLOCK_CACHE_PREFIX = 'ip_block_';
    private const ANOMALY_CACHE_PREFIX = 'anomaly_';
    private const THREAT_THRESHOLD = 5; // Number of threats before blocking
    private const BLOCK_DURATION = 3600; // 1 hour in seconds

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Analyze request for threats
     */
    public function analyzeRequest(Request $request): array
    {
        $ipAddress = $request->ip();
        $userAgent = $request->userAgent();
        $url = $request->fullUrl();
        $method = $request->method();
        $timestamp = now();

        $threats = [];

        // Check for SQL injection patterns
        $sqlThreats = $this->detectSQLInjection($request);
        $threats = array_merge($threats, $sqlThreats);

        // Check for XSS patterns
        $xssThreats = $this->detectXSS($request);
        $threats = array_merge($threats, $xssThreats);

        // Check for rapid requests
        $rapidThreats = $this->detectRapidRequests($ipAddress);
        $threats = array_merge($threats, $rapidThreats);

        // Check for suspicious user agents
        $userAgentThreats = $this->detectSuspiciousUserAgent($userAgent);
        $threats = array_merge($threats, $userAgentThreats);

        // Check for directory traversal attempts
        $directoryThreats = $this->detectDirectoryTraversal($request);
        $threats = array_merge($threats, $directoryThreats);

        // Log threats if any detected
        if (!empty($threats)) {
            $this->logThreats($ipAddress, $threats, $request);
        }

        return [
            'threats_detected' => count($threats),
            'threats' => $threats,
            'ip_address' => $ipAddress,
            'timestamp' => $timestamp
        ];
    }

    /**
     * Detect SQL injection patterns
     */
    private function detectSQLInjection(Request $request): array
    {
        $threats = [];
        $sqlPatterns = [
            '/(\bunion\b.*\bselect\b)/i',
            '/(\bselect\b.*\bfrom\b)/i',
            '/(\binsert\b.*\binto\b)/i',
            '/(\bupdate\b.*\bset\b)/i',
            '/(\bdelete\b.*\bfrom\b)/i',
            '/(\bdrop\b.*\btable\b)/i',
            '/(\balter\b.*\btable\b)/i',
            '/(\bexec\b|\bexecute\b)/i',
            '/(\bscript\b)/i',
            '/(\bjavascript\b)/i',
            '/(\bonload\b|\bonerror\b)/i'
        ];

        $allInput = $request->all();
        $inputString = json_encode($allInput);

        foreach ($sqlPatterns as $pattern) {
            if (preg_match($pattern, $inputString)) {
                $threats[] = [
                    'type' => 'sql_injection',
                    'pattern' => $pattern,
                    'severity' => 'high',
                    'description' => 'Potential SQL injection attempt detected'
                ];
            }
        }

        return $threats;
    }

    /**
     * Detect XSS patterns
     */
    private function detectXSS(Request $request): array
    {
        $threats = [];
        $xssPatterns = [
            '/<script[^>]*>.*?<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe[^>]*>/i',
            '/<object[^>]*>/i',
            '/<embed[^>]*>/i',
            '/<link[^>]*>/i',
            '/<meta[^>]*>/i'
        ];

        $allInput = $request->all();
        $inputString = json_encode($allInput);

        foreach ($xssPatterns as $pattern) {
            if (preg_match($pattern, $inputString)) {
                $threats[] = [
                    'type' => 'xss',
                    'pattern' => $pattern,
                    'severity' => 'high',
                    'description' => 'Potential XSS attempt detected'
                ];
            }
        }

        return $threats;
    }

    /**
     * Detect rapid requests
     */
    private function detectRapidRequests(string $ipAddress): array
    {
        $threats = [];
        $cacheKey = self::ANOMALY_CACHE_PREFIX . 'rapid_requests_' . $ipAddress;
        $requestCount = Cache::get($cacheKey, 0);
        
        // Increment request count
        Cache::put($cacheKey, $requestCount + 1, 60); // 1 minute window

        // Check for rapid requests (more than 100 requests per minute)
        if ($requestCount > 100) {
            $threats[] = [
                'type' => 'rapid_requests',
                'count' => $requestCount,
                'severity' => 'medium',
                'description' => 'Rapid request pattern detected'
            ];
        }

        return $threats;
    }

    /**
     * Detect suspicious user agents
     */
    private function detectSuspiciousUserAgent(string $userAgent): array
    {
        $threats = [];
        $suspiciousPatterns = [
            '/bot/i',
            '/crawler/i',
            '/spider/i',
            '/scraper/i',
            '/curl/i',
            '/wget/i',
            '/python/i',
            '/java/i'
        ];

        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $userAgent)) {
                $threats[] = [
                    'type' => 'suspicious_user_agent',
                    'user_agent' => $userAgent,
                    'severity' => 'low',
                    'description' => 'Suspicious user agent detected'
                ];
                break; // Only report once per request
            }
        }

        return $threats;
    }

    /**
     * Detect directory traversal attempts
     */
    private function detectDirectoryTraversal(Request $request): array
    {
        $threats = [];
        $traversalPatterns = [
            '/\.\.\//',
            '/\.\.\\\\/',
            '/%2e%2e%2f/',
            '/%2e%2e%5c/'
        ];

        $url = $request->fullUrl();
        $allInput = $request->all();
        $inputString = json_encode($allInput);

        foreach ($traversalPatterns as $pattern) {
            if (preg_match($pattern, $url) || preg_match($pattern, $inputString)) {
                $threats[] = [
                    'type' => 'directory_traversal',
                    'pattern' => $pattern,
                    'severity' => 'high',
                    'description' => 'Directory traversal attempt detected'
                ];
            }
        }

        return $threats;
    }

    /**
     * Log detected threats
     */
    private function logThreats(string $ipAddress, array $threats, Request $request): void
    {
        $threatData = [
            'ip_address' => $ipAddress,
            'threats' => $threats,
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()
        ];

        Log::warning('Security threats detected', $threatData);

        // Store threat count for IP
        $threatCacheKey = self::THREAT_CACHE_PREFIX . $ipAddress;
        $currentThreats = Cache::get($threatCacheKey, 0);
        Cache::put($threatCacheKey, $currentThreats + count($threats), self::BLOCK_DURATION);

        // Check if IP should be blocked
        if ($currentThreats + count($threats) >= self::THREAT_THRESHOLD) {
            $this->blockIP($ipAddress);
        }
    }

    /**
     * Block IP address
     */
    private function blockIP(string $ipAddress): void
    {
        $blockCacheKey = self::IP_BLOCK_CACHE_PREFIX . $ipAddress;
        Cache::put($blockCacheKey, true, self::BLOCK_DURATION);

        Log::critical('IP address blocked due to security threats', [
            'ip_address' => $ipAddress,
            'block_duration' => self::BLOCK_DURATION,
            'timestamp' => now()
        ]);
    }

    /**
     * Check if IP is blocked
     */
    public function isIPBlocked(string $ipAddress): bool
    {
        $blockCacheKey = self::IP_BLOCK_CACHE_PREFIX . $ipAddress;
        return Cache::has($blockCacheKey);
    }
}
