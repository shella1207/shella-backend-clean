<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SecurityMonitoringService;
use Illuminate\Support\Facades\Log;

/**
 * SecurityMonitoring
 *
 * Middleware for real-time security monitoring and threat detection
 * Implements NASA-level security monitoring capabilities
 */
class SecurityMonitoring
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
        $startTime = microtime(true);

        try {
            // Log request start
            $this->logRequestStart($request);

            // Analyze request for threats
            $threats = $this->securityService->analyzeRequest($request);
            
            // Handle detected threats
            if (!empty($threats)) {
                $this->securityService->handleThreats($threats);
            }

            // Process the request
            $response = $next($request);

            // Log request completion
            $this->logRequestCompletion($request, $response, microtime(true) - $startTime);

            // Add security headers
            $this->addSecurityHeaders($response);

            // Check for anomalies
            $this->checkForAnomalies($request, $response);

            return $response;

        } catch (\Exception $e) {
            // Log security exception
            $this->securityService->logSecurityEvent('security_exception', [
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'request_url' => $request->fullUrl(),
                'request_method' => $request->method()
            ]);

            // Re-throw the exception
            throw $e;
        }
    }

    /**
     * Log request start
     */
    private function logRequestStart(Request $request): void
    {
        $this->securityService->logSecurityEvent('request_started', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id()
        ]);
    }

    /**
     * Log request completion
     */
    private function logRequestCompletion(Request $request, $response, float $executionTime): void
    {
        $this->securityService->logSecurityEvent('request_completed', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'status_code' => $response->getStatusCode(),
            'execution_time' => $executionTime,
            'response_size' => strlen($response->getContent()),
            'user_id' => auth()->id()
        ]);
    }

    /**
     * Add security headers to response
     */
    private function addSecurityHeaders($response): void
    {
        $securityConfig = config('security.headers');

        // X-Frame-Options
        if ($securityConfig['x_frame_options']) {
            $response->header('X-Frame-Options', $securityConfig['x_frame_options']);
        }

        // X-Content-Type-Options
        if ($securityConfig['x_content_type_options']) {
            $response->header('X-Content-Type-Options', $securityConfig['x_content_type_options']);
        }

        // X-XSS-Protection
        if ($securityConfig['x_xss_protection']) {
            $response->header('X-XSS-Protection', $securityConfig['x_xss_protection']);
        }

        // Referrer-Policy
        if ($securityConfig['referrer_policy']) {
            $response->header('Referrer-Policy', $securityConfig['referrer_policy']);
        }

        // Content-Security-Policy
        if ($securityConfig['content_security_policy']) {
            $response->header('Content-Security-Policy', $securityConfig['content_security_policy']);
        }

        // Strict-Transport-Security (only for HTTPS)
        if (request()->secure() && $securityConfig['strict_transport_security']) {
            $response->header('Strict-Transport-Security', $securityConfig['strict_transport_security']);
        }

        // Custom security headers
        $response->header('X-Powered-By', 'Laravel Framework');
        $response->header('X-Request-ID', uniqid('req_', true));
    }

    /**
     * Check for anomalies in request/response
     */
    private function checkForAnomalies(Request $request, $response): void
    {
        // Check for suspicious response codes
        if ($response->getStatusCode() >= 500) {
            $this->securityService->logSecurityEvent('server_error_detected', [
                'status_code' => $response->getStatusCode(),
                'url' => $request->fullUrl(),
                'method' => $request->method()
            ]);
        }

        // Check for unusually large responses
        $responseSize = strlen($response->getContent());
        if ($responseSize > 1024 * 1024) { // 1MB
            $this->securityService->logSecurityEvent('large_response_detected', [
                'response_size' => $responseSize,
                'url' => $request->fullUrl(),
                'method' => $request->method()
            ]);
        }

        // Check for suspicious request patterns
        if ($this->isSuspiciousRequest($request)) {
            $this->securityService->logSecurityEvent('suspicious_request_pattern', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'pattern' => $this->getSuspiciousPattern($request)
            ]);
        }
    }

    /**
     * Check if request is suspicious
     */
    private function isSuspiciousRequest(Request $request): bool
    {
        $suspiciousPatterns = [
            '/\.\./', // Path traversal
            '/<script/i', // XSS attempts
            '/union\s+select/i', // SQL injection
            '/eval\s*\(/i', // Code injection
            '/system\s*\(/i', // Command injection
        ];

        $requestData = $request->all();
        
        foreach ($suspiciousPatterns as $pattern) {
            foreach ($requestData as $key => $value) {
                if (is_string($value) && preg_match($pattern, $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get suspicious pattern from request
     */
    private function getSuspiciousPattern(Request $request): string
    {
        $suspiciousPatterns = [
            '/\.\./' => 'path_traversal',
            '/<script/i' => 'xss_attempt',
            '/union\s+select/i' => 'sql_injection',
            '/eval\s*\(/i' => 'code_injection',
            '/system\s*\(/i' => 'command_injection',
        ];

        $requestData = $request->all();
        
        foreach ($suspiciousPatterns as $pattern => $type) {
            foreach ($requestData as $key => $value) {
                if (is_string($value) && preg_match($pattern, $value)) {
                    return $type;
                }
            }
        }

        return 'unknown_suspicious_pattern';
    }
}
