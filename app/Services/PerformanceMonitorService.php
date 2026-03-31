<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * PerformanceMonitorService
 * 
 * Monitors application performance and tracks slow operations
 * Provides performance analytics and optimization insights
 */
class PerformanceMonitorService
{
    private $startTime;
    private $queries = [];
    private $operationName;
    
    /**
     * Start monitoring an operation
     * 
     * @param string $operationName Name of the operation being monitored
     * @return void
     */
    public function startMonitoring(string $operationName): void
    {
        $this->startTime = microtime(true);
        $this->operationName = $operationName;
        
        // Enable query logging if in debug mode
        if (config('app.debug')) {
            DB::enableQueryLog();
        }
        
        Log::info('Performance monitoring started', [
            'operation' => $operationName,
            'start_time' => now()->toISOString()
        ]);
    }
    
    /**
     * End monitoring and return performance statistics
     * 
     * @return array Performance statistics
     */
    public function endMonitoring(): array
    {
        $endTime = microtime(true);
        $executionTime = ($endTime - $this->startTime) * 1000; // Convert to milliseconds
        
        $queryCount = count(DB::getQueryLog());
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        
        $stats = [
            'operation' => $this->operationName,
            'execution_time_ms' => round($executionTime, 2),
            'query_count' => $queryCount,
            'memory_usage' => $this->formatBytes($memoryUsage),
            'memory_peak' => $this->formatBytes($memoryPeak),
            'end_time' => now()->toISOString(),
            'status' => $this->getPerformanceStatus($executionTime, $queryCount)
        ];
        
        // Log slow operations
        if ($executionTime > 1000) { // More than 1 second
            Log::warning('Slow operation detected', $stats);
        } elseif ($executionTime > 500) { // More than 500ms
            Log::info('Moderate operation time', $stats);
        } else {
            Log::info('Operation completed efficiently', $stats);
        }
        
        return $stats;
    }
    
    /**
     * Get performance status based on execution time and query count
     * 
     * @param float $executionTime Execution time in milliseconds
     * @param int $queryCount Number of database queries
     * @return string Performance status
     */
    private function getPerformanceStatus(float $executionTime, int $queryCount): string
    {
        if ($executionTime > 2000 || $queryCount > 50) {
            return 'CRITICAL';
        } elseif ($executionTime > 1000 || $queryCount > 20) {
            return 'SLOW';
        } elseif ($executionTime > 500 || $queryCount > 10) {
            return 'MODERATE';
        } else {
            return 'GOOD';
        }
    }
    
    /**
     * Log slow queries from the current operation
     * 
     * @return array Slow queries
     */
    public function logSlowQueries(): array
    {
        $queries = DB::getQueryLog();
        $slowQueries = [];
        
        foreach ($queries as $query) {
            if ($query['time'] > 100) { // More than 100ms
                $slowQueries[] = [
                    'sql' => $query['query'],
                    'time' => $query['time'],
                    'bindings' => $query['bindings'],
                    'connection' => $query['connection'] ?? 'default'
                ];
                
                Log::warning('Slow query detected', [
                    'operation' => $this->operationName,
                    'sql' => $query['query'],
                    'time_ms' => $query['time'],
                    'bindings' => $query['bindings']
                ]);
            }
        }
        
        return $slowQueries;
    }
    
    /**
     * Get query statistics for the current operation
     * 
     * @return array Query statistics
     */
    public function getQueryStats(): array
    {
        $queries = DB::getQueryLog();
        
        if (empty($queries)) {
            return [
                'total_queries' => 0,
                'total_time' => 0,
                'average_time' => 0,
                'slow_queries' => 0,
                'slow_query_percentage' => 0
            ];
        }
        
        $totalTime = array_sum(array_column($queries, 'time'));
        $slowQueries = count(array_filter($queries, function ($query) {
            return $query['time'] > 100;
        }));
        
        return [
            'total_queries' => count($queries),
            'total_time' => $totalTime,
            'average_time' => $totalTime / count($queries),
            'slow_queries' => $slowQueries,
            'slow_query_percentage' => ($slowQueries / count($queries)) * 100
        ];
    }
    
    /**
     * Monitor a specific operation with automatic start/end
     * 
     * @param string $operationName Name of the operation
     * @param callable $operation Operation to monitor
     * @return array Performance statistics
     */
    public function monitorOperation(string $operationName, callable $operation): array
    {
        $this->startMonitoring($operationName);
        
        try {
            $result = $operation();
            $stats = $this->endMonitoring();
            $stats['success'] = true;
            $stats['result'] = $result;
            
            return $stats;
        } catch (\Exception $e) {
            $stats = $this->endMonitoring();
            $stats['success'] = false;
            $stats['error'] = $e->getMessage();
            
            Log::error('Operation failed', [
                'operation' => $operationName,
                'error' => $e->getMessage(),
                'stats' => $stats
            ]);
            
            return $stats;
        }
    }
    
    /**
     * Get performance summary for dashboard
     * 
     * @return array Performance summary
     */
    public function getPerformanceSummary(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        
        return [
            'current_memory' => $this->formatBytes($memoryUsage),
            'peak_memory' => $this->formatBytes($memoryPeak),
            'memory_limit' => ini_get('memory_limit'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'last_check' => now()->toISOString()
        ];
    }
    
    /**
     * Analyze performance bottlenecks
     * 
     * @return array Bottleneck analysis
     */
    public function analyzeBottlenecks(): array
    {
        $queries = DB::getQueryLog();
        $bottlenecks = [];
        
        // Analyze slow queries
        $slowQueries = array_filter($queries, function ($query) {
            return $query['time'] > 100;
        });
        
        if (!empty($slowQueries)) {
            $bottlenecks[] = [
                'type' => 'slow_queries',
                'count' => count($slowQueries),
                'description' => 'Multiple slow database queries detected',
                'recommendation' => 'Consider adding database indexes or optimizing queries'
            ];
        }
        
        // Analyze N+1 queries
        $queryPatterns = [];
        foreach ($queries as $query) {
            $pattern = $this->extractQueryPattern($query['query']);
            if (!isset($queryPatterns[$pattern])) {
                $queryPatterns[$pattern] = 0;
            }
            $queryPatterns[$pattern]++;
        }
        
        $nPlusOneQueries = array_filter($queryPatterns, function ($count) {
            return $count > 5; // More than 5 similar queries might indicate N+1
        });
        
        if (!empty($nPlusOneQueries)) {
            $bottlenecks[] = [
                'type' => 'n_plus_one_queries',
                'patterns' => $nPlusOneQueries,
                'description' => 'Potential N+1 query patterns detected',
                'recommendation' => 'Use eager loading to reduce database queries'
            ];
        }
        
        // Analyze memory usage
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        $memoryPercentage = ($memoryUsage / $memoryLimit) * 100;
        
        if ($memoryPercentage > 80) {
            $bottlenecks[] = [
                'type' => 'high_memory_usage',
                'usage_percentage' => round($memoryPercentage, 2),
                'description' => 'High memory usage detected',
                'recommendation' => 'Consider optimizing memory usage or increasing memory limit'
            ];
        }
        
        return $bottlenecks;
    }
    
    /**
     * Extract query pattern for analysis
     * 
     * @param string $sql SQL query
     * @return string Query pattern
     */
    private function extractQueryPattern(string $sql): string
    {
        // Remove specific values to get the pattern
        $pattern = preg_replace('/\d+/', 'N', $sql);
        $pattern = preg_replace('/\'[^\']*\'/', '?', $pattern);
        $pattern = preg_replace('/"[^"]*"/', '?', $pattern);
        
        return trim($pattern);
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
     * @param string $limit Memory limit string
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
     * Get performance recommendations
     * 
     * @return array Performance recommendations
     */
    public function getPerformanceRecommendations(): array
    {
        $recommendations = [];
        $bottlenecks = $this->analyzeBottlenecks();
        
        foreach ($bottlenecks as $bottleneck) {
            $recommendations[] = [
                'priority' => $this->getRecommendationPriority($bottleneck['type']),
                'category' => $bottleneck['type'],
                'description' => $bottleneck['description'],
                'recommendation' => $bottleneck['recommendation'],
                'impact' => $this->getRecommendationImpact($bottleneck['type'])
            ];
        }
        
        // Sort by priority
        usort($recommendations, function ($a, $b) {
            return $b['priority'] - $a['priority'];
        });
        
        return $recommendations;
    }
    
    /**
     * Get recommendation priority
     * 
     * @param string $type Bottleneck type
     * @return int Priority (higher = more important)
     */
    private function getRecommendationPriority(string $type): int
    {
        $priorities = [
            'slow_queries' => 5,
            'n_plus_one_queries' => 4,
            'high_memory_usage' => 3
        ];
        
        return $priorities[$type] ?? 1;
    }
    
    /**
     * Get recommendation impact
     * 
     * @param string $type Bottleneck type
     * @return string Impact description
     */
    private function getRecommendationImpact(string $type): string
    {
        $impacts = [
            'slow_queries' => 'High - Direct impact on response time',
            'n_plus_one_queries' => 'Medium - Increases database load',
            'high_memory_usage' => 'Medium - May cause out of memory errors'
        ];
        
        return $impacts[$type] ?? 'Low';
    }
}
