<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * MemoryMonitorService
 * 
 * Monitors and manages memory usage in the application
 * Provides memory optimization and monitoring capabilities
 */
class MemoryMonitorService
{
    private const MEMORY_LIMIT = 128 * 1024 * 1024; // 128MB
    private const WARNING_THRESHOLD = 0.8; // 80% of memory limit
    private const CRITICAL_THRESHOLD = 0.9; // 90% of memory limit
    
    /**
     * Check current memory usage and return statistics
     * 
     * @return array Memory usage statistics
     */
    public function checkMemoryUsage(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        
        $usagePercentage = ($memoryUsage / $memoryLimit) * 100;
        
        $stats = [
            'current_usage' => $this->formatBytes($memoryUsage),
            'peak_usage' => $this->formatBytes($memoryPeak),
            'memory_limit' => ini_get('memory_limit'),
            'usage_percentage' => round($usagePercentage, 2),
            'available_memory' => $this->formatBytes($memoryLimit - $memoryUsage),
            'status' => $this->getMemoryStatus($usagePercentage)
        ];
        
        // Log warnings for high memory usage
        if ($usagePercentage > (self::CRITICAL_THRESHOLD * 100)) {
            Log::critical('Critical memory usage detected', $stats);
        } elseif ($usagePercentage > (self::WARNING_THRESHOLD * 100)) {
            Log::warning('High memory usage detected', $stats);
        }
        
        return $stats;
    }
    
    /**
     * Get memory status based on usage percentage
     * 
     * @param float $usagePercentage
     * @return string Status string
     */
    private function getMemoryStatus(float $usagePercentage): string
    {
        if ($usagePercentage > (self::CRITICAL_THRESHOLD * 100)) {
            return 'CRITICAL';
        } elseif ($usagePercentage > (self::WARNING_THRESHOLD * 100)) {
            return 'WARNING';
        } else {
            return 'NORMAL';
        }
    }
    
    /**
     * Optimize memory usage
     * 
     * @return array Optimization results
     */
    public function optimizeMemory(): array
    {
        $beforeStats = $this->checkMemoryUsage();
        
        // Clear image cache if available
        if (class_exists('Illuminate\Support\Facades\Artisan')) {
            try {
                \Illuminate\Support\Facades\Artisan::call('view:clear');
                \Illuminate\Support\Facades\Artisan::call('cache:clear');
            } catch (\Exception $e) {
                Log::warning('Failed to clear caches during memory optimization', [
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        // Force garbage collection
        if (function_exists('gc_collect_cycles')) {
            $collected = gc_collect_cycles();
            Log::info('Garbage collection completed', ['collected' => $collected]);
        }
        
        $afterStats = $this->checkMemoryUsage();
        
        $optimization = [
            'before' => $beforeStats,
            'after' => $afterStats,
            'memory_freed' => $this->formatBytes(
                $this->parseMemoryLimit($beforeStats['current_usage']) - 
                $this->parseMemoryLimit($afterStats['current_usage'])
            ),
            'optimization_successful' => $afterStats['usage_percentage'] < $beforeStats['usage_percentage']
        ];
        
        Log::info('Memory optimization completed', $optimization);
        
        return $optimization;
    }
    
    /**
     * Monitor memory usage continuously
     * 
     * @param int $intervalSeconds Check interval in seconds
     * @param int $maxChecks Maximum number of checks
     * @return void
     */
    public function monitorMemoryUsage(int $intervalSeconds = 60, int $maxChecks = 10): void
    {
        $checks = 0;
        
        while ($checks < $maxChecks) {
            $stats = $this->checkMemoryUsage();
            
            Log::info('Memory usage check', [
                'check_number' => $checks + 1,
                'memory_stats' => $stats
            ]);
            
            // If memory usage is critical, trigger optimization
            if ($stats['status'] === 'CRITICAL') {
                $this->optimizeMemory();
            }
            
            $checks++;
            
            if ($checks < $maxChecks) {
                sleep($intervalSeconds);
            }
        }
    }
    
    /**
     * Get memory usage trend over time
     * 
     * @param int $samples Number of samples to collect
     * @param int $intervalSeconds Interval between samples
     * @return array Memory usage trend
     */
    public function getMemoryTrend(int $samples = 5, int $intervalSeconds = 10): array
    {
        $trend = [];
        
        for ($i = 0; $i < $samples; $i++) {
            $stats = $this->checkMemoryUsage();
            $trend[] = [
                'timestamp' => now()->toISOString(),
                'usage_bytes' => $this->parseMemoryLimit($stats['current_usage']),
                'usage_percentage' => $stats['usage_percentage'],
                'status' => $stats['status']
            ];
            
            if ($i < $samples - 1) {
                sleep($intervalSeconds);
            }
        }
        
        return $trend;
    }
    
    /**
     * Check if memory usage is within acceptable limits
     * 
     * @return bool True if memory usage is acceptable
     */
    public function isMemoryUsageAcceptable(): bool
    {
        $stats = $this->checkMemoryUsage();
        return $stats['status'] !== 'CRITICAL';
    }
    
    /**
     * Get memory usage alerts
     * 
     * @return array Array of alerts
     */
    public function getMemoryAlerts(): array
    {
        $stats = $this->checkMemoryUsage();
        $alerts = [];
        
        if ($stats['status'] === 'CRITICAL') {
            $alerts[] = [
                'level' => 'CRITICAL',
                'message' => 'Memory usage is critical. Immediate action required.',
                'usage_percentage' => $stats['usage_percentage']
            ];
        } elseif ($stats['status'] === 'WARNING') {
            $alerts[] = [
                'level' => 'WARNING',
                'message' => 'Memory usage is high. Consider optimization.',
                'usage_percentage' => $stats['usage_percentage']
            ];
        }
        
        return $alerts;
    }
    
    /**
     * Format bytes to human readable format
     * 
     * @param int $bytes
     * @return string Formatted bytes
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }
    
    /**
     * Parse memory limit string to bytes
     * 
     * @param string $limit Memory limit string (e.g., "128M", "1G")
     * @return int Memory limit in bytes
     */
    private function parseMemoryLimit(string $limit): int
    {
        $unit = strtolower(substr($limit, -1));
        $value = (int) substr($limit, 0, -1);
        
        switch ($unit) {
            case 'k':
                return $value * 1024;
            case 'm':
                return $value * 1024 * 1024;
            case 'g':
                return $value * 1024 * 1024 * 1024;
            default:
                return $value;
        }
    }
    
    /**
     * Get memory usage summary for dashboard
     * 
     * @return array Memory summary
     */
    public function getMemorySummary(): array
    {
        $stats = $this->checkMemoryUsage();
        
        return [
            'current_usage' => $stats['current_usage'],
            'usage_percentage' => $stats['usage_percentage'],
            'status' => $stats['status'],
            'available_memory' => $stats['available_memory'],
            'alerts' => $this->getMemoryAlerts(),
            'last_check' => now()->toISOString()
        ];
    }
    
    /**
     * Set custom memory thresholds
     * 
     * @param float $warningThreshold Warning threshold (0.0 to 1.0)
     * @param float $criticalThreshold Critical threshold (0.0 to 1.0)
     * @return void
     */
    public function setMemoryThresholds(float $warningThreshold, float $criticalThreshold): void
    {
        // Note: In a real implementation, you would store these in config or database
        // For now, we'll just log the request
        Log::info('Memory thresholds update requested', [
            'warning_threshold' => $warningThreshold,
            'critical_threshold' => $criticalThreshold
        ]);
    }
}
