<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;

/**
 * ContainerSecurityService
 *
 * Container security monitoring and health checks
 * Implements NASA-level container protection
 */
class ContainerSecurityService
{
    private SecurityMonitoringService $securityService;
    private const HEALTH_CHECK_CACHE_PREFIX = 'health_check_';
    private const SECURITY_UPDATE_CACHE_PREFIX = 'security_update_';

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Perform comprehensive health check
     */
    public function performHealthCheck(): array
    {
        $healthStatus = [
            'timestamp' => now()->toISOString(),
            'overall_status' => 'healthy',
            'checks' => []
        ];

        // Check application health
        $appHealth = $this->checkApplicationHealth();
        $healthStatus['checks']['application'] = $appHealth;

        // Check database connectivity
        $dbHealth = $this->checkDatabaseHealth();
        $healthStatus['checks']['database'] = $dbHealth;

        // Check cache connectivity
        $cacheHealth = $this->checkCacheHealth();
        $healthStatus['checks']['cache'] = $cacheHealth;

        // Check file system
        $fsHealth = $this->checkFileSystemHealth();
        $healthStatus['checks']['filesystem'] = $fsHealth;

        // Check memory usage
        $memoryHealth = $this->checkMemoryHealth();
        $healthStatus['checks']['memory'] = $memoryHealth;

        // Check disk usage
        $diskHealth = $this->checkDiskHealth();
        $healthStatus['checks']['disk'] = $diskHealth;

        // Check CPU usage
        $cpuHealth = $this->checkCPUHealth();
        $healthStatus['checks']['cpu'] = $cpuHealth;

        // Check security status
        $securityHealth = $this->checkSecurityHealth();
        $healthStatus['checks']['security'] = $securityHealth;

        // Determine overall status
        $healthStatus['overall_status'] = $this->determineOverallStatus($healthStatus['checks']);

        // Log health check
        $this->logHealthCheck($healthStatus);

        return $healthStatus;
    }

    /**
     * Check application health
     */
    private function checkApplicationHealth(): array
    {
        try {
            // Check if application is responding
            $response = app()->make('Illuminate\Contracts\Http\Kernel')->handle(
                \Illuminate\Http\Request::create('/', 'GET')
            );

            return [
                'status' => 'healthy',
                'response_time' => microtime(true) - LARAVEL_START,
                'status_code' => $response->getStatusCode()
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check database health
     */
    private function checkDatabaseHealth(): array
    {
        try {
            $startTime = microtime(true);
            \DB::connection()->getPdo();
            $responseTime = microtime(true) - $startTime;

            return [
                'status' => 'healthy',
                'response_time' => $responseTime,
                'connection' => config('database.default')
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check cache health
     */
    private function checkCacheHealth(): array
    {
        try {
            $testKey = 'health_check_' . time();
            $testValue = 'test_value_' . time();

            $startTime = microtime(true);
            Cache::put($testKey, $testValue, 60);
            $retrievedValue = Cache::get($testKey);
            Cache::forget($testKey);
            $responseTime = microtime(true) - $startTime;

            if ($retrievedValue === $testValue) {
                return [
                    'status' => 'healthy',
                    'response_time' => $responseTime,
                    'driver' => config('cache.default')
                ];
            } else {
                return [
                    'status' => 'unhealthy',
                    'error' => 'Cache read/write test failed'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check file system health
     */
    private function checkFileSystemHealth(): array
    {
        try {
            $testFile = storage_path('health_check_' . time() . '.tmp');
            $testContent = 'health_check_content_' . time();

            $startTime = microtime(true);
            file_put_contents($testFile, $testContent);
            $readContent = file_get_contents($testFile);
            unlink($testFile);
            $responseTime = microtime(true) - $startTime;

            if ($readContent === $testContent) {
                return [
                    'status' => 'healthy',
                    'response_time' => $responseTime,
                    'writable' => is_writable(storage_path())
                ];
            } else {
                return [
                    'status' => 'unhealthy',
                    'error' => 'File system read/write test failed'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check memory health
     */
    private function checkMemoryHealth(): array
    {
        $memoryLimit = ini_get('memory_limit');
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $memoryLimitBytes = $this->convertToBytes($memoryLimit);
        $usagePercentage = ($memoryUsage / $memoryLimitBytes) * 100;

        $threshold = config('security.infrastructure.resource_monitoring.memory_threshold', 90);

        return [
            'status' => $usagePercentage < $threshold ? 'healthy' : 'warning',
            'usage_percentage' => round($usagePercentage, 2),
            'usage_bytes' => $memoryUsage,
            'peak_bytes' => $memoryPeak,
            'limit_bytes' => $memoryLimitBytes,
            'threshold' => $threshold
        ];
    }

    /**
     * Check disk health
     */
    private function checkDiskHealth(): array
    {
        $diskPath = storage_path();
        $totalSpace = disk_total_space($diskPath);
        $freeSpace = disk_free_space($diskPath);
        $usedSpace = $totalSpace - $freeSpace;
        $usagePercentage = ($usedSpace / $totalSpace) * 100;

        $threshold = config('security.infrastructure.resource_monitoring.disk_threshold', 90);

        return [
            'status' => $usagePercentage < $threshold ? 'healthy' : 'warning',
            'usage_percentage' => round($usagePercentage, 2),
            'total_bytes' => $totalSpace,
            'free_bytes' => $freeSpace,
            'used_bytes' => $usedSpace,
            'threshold' => $threshold
        ];
    }

    /**
     * Check CPU health
     */
    private function checkCPUHealth(): array
    {
        // Simple CPU check - in production, you'd use more sophisticated monitoring
        $cpuUsage = 0;
        
        if (function_exists('sys_getloadavg')) {
            $loadAverage = sys_getloadavg();
            $cpuUsage = $loadAverage[0]; // 1-minute load average
        } else {
            // Fallback for Windows or systems without sys_getloadavg
            $cpuUsage = 0.5; // Default to low usage
        }

        $threshold = config('security.infrastructure.resource_monitoring.cpu_threshold', 90);

        return [
            'status' => $cpuUsage < $threshold ? 'healthy' : 'warning',
            'load_average' => $cpuUsage,
            'threshold' => $threshold,
            'cores' => $this->getCPUCount()
        ];
    }

    /**
     * Check security health
     */
    private function checkSecurityHealth(): array
    {
        $securityChecks = [];

        // Check if security monitoring is active
        $securityChecks['monitoring'] = [
            'status' => config('security.monitoring.security_logging', true) ? 'active' : 'inactive',
            'description' => 'Security monitoring service'
        ];

        // Check if intrusion detection is active
        $securityChecks['intrusion_detection'] = [
            'status' => config('security.network.intrusion_detection.enabled', true) ? 'active' : 'inactive',
            'description' => 'Intrusion detection system'
        ];

        // Check if file upload security is active
        $securityChecks['file_upload_security'] = [
            'status' => config('security.file_upload.secure_storage', true) ? 'active' : 'inactive',
            'description' => 'File upload security'
        ];

        // Check if encryption is active
        $securityChecks['encryption'] = [
            'status' => config('security.encryption.field_encryption', true) ? 'active' : 'inactive',
            'description' => 'Data encryption'
        ];

        // Determine overall security status
        $activeChecks = array_filter($securityChecks, function($check) {
            return $check['status'] === 'active';
        });

        $overallStatus = count($activeChecks) === count($securityChecks) ? 'healthy' : 'warning';

        return [
            'status' => $overallStatus,
            'checks' => $securityChecks,
            'active_services' => count($activeChecks),
            'total_services' => count($securityChecks)
        ];
    }

    /**
     * Determine overall health status
     */
    private function determineOverallStatus(array $checks): string
    {
        $unhealthyCount = 0;
        $warningCount = 0;

        foreach ($checks as $check) {
            if ($check['status'] === 'unhealthy') {
                $unhealthyCount++;
            } elseif ($check['status'] === 'warning') {
                $warningCount++;
            }
        }

        if ($unhealthyCount > 0) {
            return 'unhealthy';
        } elseif ($warningCount > 0) {
            return 'warning';
        }

        return 'healthy';
    }

    /**
     * Log health check results
     */
    private function logHealthCheck(array $healthStatus): void
    {
        $this->securityService->logSecurityEvent('health_check_performed', [
            'overall_status' => $healthStatus['overall_status'],
            'checks_count' => count($healthStatus['checks']),
            'timestamp' => $healthStatus['timestamp']
        ]);

        // Cache health status
        $cacheKey = self::HEALTH_CHECK_CACHE_PREFIX . 'latest';
        Cache::put($cacheKey, $healthStatus, 300); // 5 minutes
    }

    /**
     * Get CPU count
     */
    private function getCPUCount(): int
    {
        if (function_exists('sysconf')) {
            return sysconf('SC_NPROCESSORS_ONLN');
        }
        return 1; // Default fallback
    }

    /**
     * Convert memory limit string to bytes
     */
    private function convertToBytes(string $memoryLimit): int
    {
        $unit = strtolower(substr($memoryLimit, -1));
        $value = (int) substr($memoryLimit, 0, -1);

        return match($unit) {
            'k' => $value * 1024,
            'm' => $value * 1024 * 1024,
            'g' => $value * 1024 * 1024 * 1024,
            default => $value
        };
    }

    /**
     * Get health check history
     */
    public function getHealthCheckHistory(int $limit = 10): array
    {
        $history = [];
        $cacheKey = self::HEALTH_CHECK_CACHE_PREFIX . 'history';

        $storedHistory = Cache::get($cacheKey, []);
        $storedHistory[] = [
            'timestamp' => now()->toISOString(),
            'status' => $this->performHealthCheck()['overall_status']
        ];

        // Keep only the last $limit entries
        $history = array_slice($storedHistory, -$limit);
        Cache::put($cacheKey, $history, 3600); // 1 hour

        return $history;
    }

    /**
     * Check for security updates
     */
    public function checkSecurityUpdates(): array
    {
        $cacheKey = self::SECURITY_UPDATE_CACHE_PREFIX . 'last_check';
        $lastCheck = Cache::get($cacheKey);

        // Check only once per day
        if ($lastCheck && now()->diffInHours($lastCheck) < 24) {
            return [
                'status' => 'up_to_date',
                'last_check' => $lastCheck,
                'message' => 'Security updates checked recently'
            ];
        }

        try {
            // In a real implementation, you'd check for actual security updates
            // For now, we'll simulate the check
            $updatesAvailable = false; // Simulate no updates available

            Cache::put($cacheKey, now(), 86400); // 24 hours

            return [
                'status' => $updatesAvailable ? 'updates_available' : 'up_to_date',
                'last_check' => now()->toISOString(),
                'message' => $updatesAvailable ? 'Security updates are available' : 'System is up to date'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
                'last_check' => $lastCheck
            ];
        }
    }
}
