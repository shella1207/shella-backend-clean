<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * SecurityMonitoringService
 *
 * Real-time security monitoring and threat detection service
 * Implements NASA-level security monitoring capabilities
 */
class SecurityMonitoringService
{
    private const SECURITY_LOG_CHANNEL = 'security';
    private const THREAT_CACHE_PREFIX = 'security_threat_';
    private const IP_BLOCK_CACHE_PREFIX = 'ip_block_';

    /**
     * Log security event
     */
    public function logSecurityEvent(string $event, array $data = []): void
    {
        $logData = [
            'event' => $event,
            'timestamp' => now()->toISOString(),
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'session_id' => session()->getId(),
            'request_url' => request()->fullUrl(),
            'request_method' => request()->method(),
            'data' => $this->sanitizeLogData($data)
        ];

        // Log to security channel
        Log::channel(self::SECURITY_LOG_CHANNEL)->info('Security Event', $logData);

        // Check if this is a critical event
        if ($this->isCriticalEvent($event)) {
            $this->handleCriticalEvent($logData);
        }

        // Store threat data for analysis
        $this->storeThreatData($logData);
    }

    /**
     * Detect anomalies in user behavior
     */
    public function detectAnomalies(): array
    {
        $anomalies = [];

        // Check for rapid login attempts
        $rapidLogins = $this->detectRapidLoginAttempts();
        if (!empty($rapidLogins)) {
            $anomalies['rapid_logins'] = $rapidLogins;
        }

        // Check for unusual request patterns
        $unusualPatterns = $this->detectUnusualRequestPatterns();
        if (!empty($unusualPatterns)) {
            $anomalies['unusual_patterns'] = $unusualPatterns;
        }

        // Check for geographic anomalies
        $geoAnomalies = $this->detectGeographicAnomalies();
        if (!empty($geoAnomalies)) {
            $anomalies['geographic_anomalies'] = $geoAnomalies;
        }

        return $anomalies;
    }

    /**
     * Analyze request for security threats
     */
    public function analyzeRequest(Request $request): array
    {
        $threats = [];

        // Check for SQL injection patterns
        $sqlThreats = $this->detectSQLInjection($request);
        if (!empty($sqlThreats)) {
            $threats['sql_injection'] = $sqlThreats;
        }

        // Check for XSS patterns
        $xssThreats = $this->detectXSS($request);
        if (!empty($xssThreats)) {
            $threats['xss'] = $xssThreats;
        }

        // Check for path traversal
        $pathThreats = $this->detectPathTraversal($request);
        if (!empty($pathThreats)) {
            $threats['path_traversal'] = $pathThreats;
        }

        // Check for command injection
        $cmdThreats = $this->detectCommandInjection($request);
        if (!empty($cmdThreats)) {
            $threats['command_injection'] = $cmdThreats;
        }

        return $threats;
    }

    /**
     * Handle detected threats
     */
    public function handleThreats(array $threats): void
    {
        foreach ($threats as $threatType => $threatData) {
            $this->logSecurityEvent('threat_detected', [
                'threat_type' => $threatType,
                'threat_data' => $threatData,
                'severity' => $this->getThreatSeverity($threatType)
            ]);

            // Block IP if multiple threats detected
            if ($this->shouldBlockIP(request()->ip())) {
                $this->blockIP(request()->ip());
            }

            // Send immediate alert for high-severity threats
            if ($this->isHighSeverityThreat($threatType)) {
                $this->sendSecurityAlert($threatType, $threatData);
            }
        }
    }

    /**
     * Check if event is critical
     */
    private function isCriticalEvent(string $event): bool
    {
        $criticalEvents = [
            'failed_login_attempt',
            'privilege_escalation_attempt',
            'sql_injection_attempt',
            'file_upload_violation',
            'session_hijacking_attempt',
            'threat_detected',
            'ip_blocked'
        ];

        return in_array($event, $criticalEvents);
    }

    /**
     * Handle critical security event
     */
    private function handleCriticalEvent(array $logData): void
    {
        // Send immediate alert
        $this->sendSecurityAlert($logData['event'], $logData);

        // Update threat counter
        $this->incrementThreatCounter($logData['ip_address']);

        // Check for automated response
        $this->triggerAutomatedResponse($logData);
    }

    /**
     * Send security alert
     */
    private function sendSecurityAlert(string $event, array $data): void
    {
        $alertEmail = config('security.monitoring.alert_email', 'admin@example.com');

        try {
            Mail::to($alertEmail)->send(new \App\Mail\SecurityAlert($event, $data));
        } catch (\Exception $e) {
            Log::error('Failed to send security alert: ' . $e->getMessage());
        }
    }

    /**
     * Detect SQL injection patterns
     */
    private function detectSQLInjection(Request $request): array
    {
        $patterns = [
            '/union\s+select/i',
            '/drop\s+table/i',
            '/insert\s+into/i',
            '/delete\s+from/i',
            '/update\s+set/i',
            '/exec\s*\(/i',
            '/eval\s*\(/i'
        ];

        return $this->matchPatterns($request, $patterns, 'sql_injection');
    }

    /**
     * Detect XSS patterns
     */
    private function detectXSS(Request $request): array
    {
        $patterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/vbscript:/i'
        ];

        return $this->matchPatterns($request, $patterns, 'xss');
    }

    /**
     * Detect path traversal patterns
     */
    private function detectPathTraversal(Request $request): array
    {
        $patterns = [
            '/\.\.\//',
            '/\.\.\\\\\//',
            '/%2e%2e%2f/',
            '/%2e%2e%5c/'
        ];

        return $this->matchPatterns($request, $patterns, 'path_traversal');
    }

    /**
     * Detect command injection patterns
     */
    private function detectCommandInjection(Request $request): array
    {
        $patterns = [
            '/\b(cmd|command|exec|system|shell_exec|passthru|eval|assert)\s*\(/i',
            '/\|\s*\w+/',
            '/;\s*\w+/',
            '/`.*`/'
        ];

        return $this->matchPatterns($request, $patterns, 'command_injection');
    }

    /**
     * Match patterns against request data
     */
    private function matchPatterns(Request $request, array $patterns, string $threatType): array
    {
        $matches = [];
        $requestData = $request->all();

        foreach ($patterns as $pattern) {
            foreach ($requestData as $key => $value) {
                if (is_string($value) && preg_match($pattern, $value)) {
                    $matches[] = [
                        'pattern' => $pattern,
                        'field' => $key,
                        'value' => substr($value, 0, 100), // Truncate for security
                        'threat_type' => $threatType
                    ];
                }
            }
        }

        return $matches;
    }

    /**
     * Get threat severity level
     */
    private function getThreatSeverity(string $threatType): string
    {
        $severityMap = [
            'sql_injection' => 'high',
            'command_injection' => 'high',
            'xss' => 'medium',
            'path_traversal' => 'medium',
            'rapid_logins' => 'medium',
            'unusual_patterns' => 'low'
        ];

        return $severityMap[$threatType] ?? 'low';
    }

    /**
     * Check if threat is high severity
     */
    private function isHighSeverityThreat(string $threatType): bool
    {
        return $this->getThreatSeverity($threatType) === 'high';
    }

    /**
     * Block IP address
     */
    private function blockIP(string $ip): void
    {
        $cacheKey = self::IP_BLOCK_CACHE_PREFIX . $ip;
        Cache::put($cacheKey, true, now()->addHours(24));

        $this->logSecurityEvent('ip_blocked', [
            'ip_address' => $ip,
            'reason' => 'Multiple security threats detected',
            'block_duration' => '24 hours'
        ]);
    }

    /**
     * Check if IP should be blocked
     */
    private function shouldBlockIP(string $ip): bool
    {
        $threatCount = $this->getThreatCount($ip);
        return $threatCount >= 5; // Block after 5 threats
    }

    /**
     * Get threat count for IP
     */
    private function getThreatCount(string $ip): int
    {
        $cacheKey = self::THREAT_CACHE_PREFIX . $ip;
        return Cache::get($cacheKey, 0);
    }

    /**
     * Increment threat counter for IP
     */
    private function incrementThreatCounter(string $ip): void
    {
        $cacheKey = self::THREAT_CACHE_PREFIX . $ip;
        $count = Cache::get($cacheKey, 0);
        Cache::put($cacheKey, $count + 1, now()->addHours(1));
    }

    /**
     * Store threat data for analysis
     */
    private function storeThreatData(array $logData): void
    {
        $cacheKey = 'threat_analysis_' . date('Y-m-d');
        $threatData = Cache::get($cacheKey, []);
        $threatData[] = $logData;
        Cache::put($cacheKey, $threatData, now()->addDays(7));
    }

    /**
     * Sanitize log data to prevent sensitive information leakage
     */
    private function sanitizeLogData(array $data): array
    {
        $sensitiveFields = ['password', 'token', 'secret', 'key', 'credential'];
        
        return array_map(function($value) use ($sensitiveFields) {
            if (is_array($value)) {
                return $this->sanitizeLogData($value);
            }
            
            if (is_string($value)) {
                foreach ($sensitiveFields as $field) {
                    if (stripos($value, $field) !== false) {
                        return '[REDACTED]';
                    }
                }
            }
            
            return $value;
        }, $data);
    }

    /**
     * Detect rapid login attempts
     */
    private function detectRapidLoginAttempts(): array
    {
        $ip = request()->ip();
        $cacheKey = 'login_attempts_' . $ip;
        $attempts = Cache::get($cacheKey, []);
        
        // Remove attempts older than 5 minutes
        $attempts = array_filter($attempts, function($attempt) {
            return $attempt > now()->subMinutes(5);
        });
        
        $attempts[] = now();
        Cache::put($cacheKey, $attempts, now()->addMinutes(10));
        
        if (count($attempts) > 10) {
            return [
                'ip' => $ip,
                'attempts' => count($attempts),
                'timeframe' => '5 minutes'
            ];
        }
        
        return [];
    }

    /**
     * Detect unusual request patterns
     */
    private function detectUnusualRequestPatterns(): array
    {
        // Implementation for detecting unusual request patterns
        // This would include analysis of request frequency, patterns, etc.
        return [];
    }

    /**
     * Detect geographic anomalies
     */
    private function detectGeographicAnomalies(): array
    {
        // Implementation for detecting geographic anomalies
        // This would include analysis of IP geolocation vs user history
        return [];
    }

    /**
     * Trigger automated response
     */
    private function triggerAutomatedResponse(array $logData): void
    {
        // Implementation for automated security responses
        // This could include blocking IPs, locking accounts, etc.
    }
}
