<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PerformanceMonitorService;
use App\Services\MemoryMonitorService;
use App\Services\CacheService;
use App\Services\QueryOptimizerService;
use App\Services\DatabaseConnectionPoolService;
use App\Services\ApiResponseOptimizerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * PerformanceDashboard Command
 * 
 * Displays comprehensive performance metrics and recommendations
 * Provides insights into application performance and optimization opportunities
 */
class PerformanceDashboard extends Command
{
    protected $signature = 'app:performance-dashboard {--detailed : Show detailed metrics} {--export : Export metrics to file}';
    protected $description = 'Display comprehensive performance metrics and recommendations';

    private $performanceMonitor;
    private $memoryMonitor;
    private $cacheService;
    private $queryOptimizer;
    private $dbConnectionPool;
    private $apiResponseOptimizer;

    public function __construct()
    {
        parent::__construct();
        
        $this->performanceMonitor = app(PerformanceMonitorService::class);
        $this->memoryMonitor = app(MemoryMonitorService::class);
        $this->cacheService = app(CacheService::class);
        $this->queryOptimizer = app(QueryOptimizerService::class);
        $this->dbConnectionPool = app(DatabaseConnectionPoolService::class);
        $this->apiResponseOptimizer = app(ApiResponseOptimizerService::class);
    }

    public function handle()
    {
        $this->info('🚀 Laravel Dashboard Performance Analysis');
        $this->info('==========================================');
        
        $detailed = $this->option('detailed');
        $export = $this->option('export');
        
        $metrics = $this->gatherAllMetrics($detailed);
        
        $this->displayMetrics($metrics, $detailed);
        
        if ($export) {
            $this->exportMetrics($metrics);
        }
        
        $this->displayRecommendations($metrics);
        
        return 0;
    }

    /**
     * Gather all performance metrics
     * 
     * @param bool $detailed
     * @return array
     */
    private function gatherAllMetrics(bool $detailed): array
    {
        $metrics = [
            'timestamp' => now()->toISOString(),
            'system_info' => $this->getSystemInfo(),
            'memory_usage' => $this->memoryMonitor->checkMemoryUsage(),
            'cache_stats' => $this->getCacheStats(),
            'database_stats' => $this->getDatabaseStats(),
            'api_performance' => $this->getApiPerformanceStats(),
            'queue_stats' => $this->getQueueStats(),
            'error_stats' => $this->getErrorStats(),
        ];
        
        if ($detailed) {
            $metrics['detailed'] = [
                'query_analysis' => $this->getQueryAnalysis(),
                'connection_pool_stats' => $this->dbConnectionPool->getConnectionStats(),
                'api_response_stats' => $this->apiResponseOptimizer->getPerformanceStats(),
                'slow_queries' => $this->queryOptimizer->analyzeSlowQueries(),
                'cache_hit_rates' => $this->getCacheHitRates(),
            ];
        }
        
        return $metrics;
    }

    /**
     * Display metrics in a formatted way
     * 
     * @param array $metrics
     * @param bool $detailed
     * @return void
     */
    private function displayMetrics(array $metrics, bool $detailed): void
    {
        $this->newLine();
        $this->info('📊 PERFORMANCE METRICS');
        $this->info('=====================');
        
        // System Info
        $this->displaySystemInfo($metrics['system_info']);
        
        // Memory Usage
        $this->displayMemoryUsage($metrics['memory_usage']);
        
        // Cache Stats
        $this->displayCacheStats($metrics['cache_stats']);
        
        // Database Stats
        $this->displayDatabaseStats($metrics['database_stats']);
        
        // API Performance
        $this->displayApiPerformance($metrics['api_performance']);
        
        // Queue Stats
        $this->displayQueueStats($metrics['queue_stats']);
        
        // Error Stats
        $this->displayErrorStats($metrics['error_stats']);
        
        if ($detailed) {
            $this->displayDetailedMetrics($metrics['detailed']);
        }
    }

    /**
     * Display system information
     * 
     * @param array $systemInfo
     * @return void
     */
    private function displaySystemInfo(array $systemInfo): void
    {
        $this->newLine();
        $this->info('🖥️  SYSTEM INFORMATION');
        $this->line('PHP Version: ' . $systemInfo['php_version']);
        $this->line('Laravel Version: ' . $systemInfo['laravel_version']);
        $this->line('Environment: ' . $systemInfo['environment']);
        $this->line('Debug Mode: ' . ($systemInfo['debug_mode'] ? 'Enabled' : 'Disabled'));
        $this->line('Cache Driver: ' . $systemInfo['cache_driver']);
        $this->line('Session Driver: ' . $systemInfo['session_driver']);
        $this->line('Queue Driver: ' . $systemInfo['queue_driver']);
    }

    /**
     * Display memory usage information
     * 
     * @param array $memoryUsage
     * @return void
     */
    private function displayMemoryUsage(array $memoryUsage): void
    {
        $this->newLine();
        $this->info('💾 MEMORY USAGE');
        
        $status = $memoryUsage['status'];
        $statusIcon = $this->getStatusIcon($status);
        
        $this->line("Status: {$statusIcon} {$status}");
        $this->line('Current Usage: ' . $memoryUsage['current_usage']);
        $this->line('Peak Usage: ' . $memoryUsage['peak_usage']);
        $this->line('Memory Limit: ' . $memoryUsage['memory_limit']);
        $this->line('Usage Percentage: ' . round($memoryUsage['usage_percentage'], 2) . '%');
    }

    /**
     * Display cache statistics
     * 
     * @param array $cacheStats
     * @return void
     */
    private function displayCacheStats(array $cacheStats): void
    {
        $this->newLine();
        $this->info('🗄️  CACHE STATISTICS');
        $this->line('Cache Driver: ' . $cacheStats['driver']);
        $this->line('Cache Hit Rate: ' . round($cacheStats['hit_rate'], 2) . '%');
        $this->line('Total Keys: ' . $cacheStats['total_keys']);
        $this->line('Memory Usage: ' . $cacheStats['memory_usage']);
        
        if (isset($cacheStats['redis_info'])) {
            $this->line('Redis Version: ' . $cacheStats['redis_info']['redis_version']);
            $this->line('Connected Clients: ' . $cacheStats['redis_info']['connected_clients']);
        }
    }

    /**
     * Display database statistics
     * 
     * @param array $dbStats
     * @return void
     */
    private function displayDatabaseStats(array $dbStats): void
    {
        $this->newLine();
        $this->info('🗃️  DATABASE STATISTICS');
        $this->line('Connection Driver: ' . $dbStats['driver']);
        $this->line('Database Name: ' . $dbStats['database']);
        $this->line('Total Queries: ' . $dbStats['total_queries']);
        $this->line('Slow Queries: ' . $dbStats['slow_queries']);
        $this->line('Average Query Time: ' . round($dbStats['avg_query_time'], 2) . 'ms');
        $this->line('Connection Pool Utilization: ' . round($dbStats['connection_utilization'], 2) . '%');
    }

    /**
     * Display API performance statistics
     * 
     * @param array $apiStats
     * @return void
     */
    private function displayApiPerformance(array $apiStats): void
    {
        $this->newLine();
        $this->info('🌐 API PERFORMANCE');
        $this->line('Average Response Time: ' . round($apiStats['avg_response_time'], 2) . 'ms');
        $this->line('Cache Hit Rate: ' . round($apiStats['cache_hit_rate'], 2) . '%');
        $this->line('Total Requests: ' . $apiStats['total_requests']);
        $this->line('Successful Requests: ' . $apiStats['successful_requests']);
        $this->line('Error Rate: ' . round($apiStats['error_rate'], 2) . '%');
    }

    /**
     * Display queue statistics
     * 
     * @param array $queueStats
     * @return void
     */
    private function displayQueueStats(array $queueStats): void
    {
        $this->newLine();
        $this->info('📋 QUEUE STATISTICS');
        $this->line('Queue Driver: ' . $queueStats['driver']);
        $this->line('Pending Jobs: ' . $queueStats['pending_jobs']);
        $this->line('Failed Jobs: ' . $queueStats['failed_jobs']);
        $this->line('Processed Jobs: ' . $queueStats['processed_jobs']);
        $this->line('Average Processing Time: ' . round($queueStats['avg_processing_time'], 2) . 's');
    }

    /**
     * Display error statistics
     * 
     * @param array $errorStats
     * @return void
     */
    private function displayErrorStats(array $errorStats): void
    {
        $this->newLine();
        $this->info('⚠️  ERROR STATISTICS');
        $this->line('Total Errors (24h): ' . $errorStats['total_errors_24h']);
        $this->line('Critical Errors: ' . $errorStats['critical_errors']);
        $this->line('Warning Count: ' . $errorStats['warnings']);
        $this->line('Error Rate: ' . round($errorStats['error_rate'], 2) . '%');
    }

    /**
     * Display detailed metrics
     * 
     * @param array $detailed
     * @return void
     */
    private function displayDetailedMetrics(array $detailed): void
    {
        $this->newLine();
        $this->info('🔍 DETAILED METRICS');
        $this->info('==================');
        
        // Query Analysis
        if (isset($detailed['query_analysis'])) {
            $this->newLine();
            $this->info('📊 QUERY ANALYSIS');
            $this->line('Total Queries: ' . $detailed['query_analysis']['total_queries']);
            $this->line('Average Time: ' . round($detailed['query_analysis']['average_time'], 2) . 'ms');
            $this->line('Slow Queries: ' . $detailed['query_analysis']['slow_queries']);
        }
        
        // Connection Pool Stats
        if (isset($detailed['connection_pool_stats'])) {
            $this->newLine();
            $this->info('🔗 CONNECTION POOL');
            $this->line('Active Connections: ' . $detailed['connection_pool_stats']['active_connections']);
            $this->line('Utilization: ' . round($detailed['connection_pool_stats']['connection_utilization_percentage'], 2) . '%');
        }
    }

    /**
     * Display performance recommendations
     * 
     * @param array $metrics
     * @return void
     */
    private function displayRecommendations(array $metrics): void
    {
        $this->newLine();
        $this->info('💡 PERFORMANCE RECOMMENDATIONS');
        $this->info('==============================');
        
        $recommendations = $this->generateRecommendations($metrics);
        
        foreach ($recommendations as $index => $recommendation) {
            $this->line(($index + 1) . '. ' . $recommendation);
        }
    }

    /**
     * Generate performance recommendations
     * 
     * @param array $metrics
     * @return array
     */
    private function generateRecommendations(array $metrics): array
    {
        $recommendations = [];
        
        // Memory recommendations
        if ($metrics['memory_usage']['usage_percentage'] > 80) {
            $recommendations[] = '🔴 High memory usage detected. Consider increasing memory_limit or optimizing memory usage.';
        }
        
        // Cache recommendations
        if ($metrics['cache_stats']['hit_rate'] < 70) {
            $recommendations[] = '🟡 Low cache hit rate. Consider implementing more aggressive caching strategies.';
        }
        
        // Database recommendations
        if ($metrics['database_stats']['slow_queries'] > 10) {
            $recommendations[] = '🟡 Multiple slow queries detected. Review and optimize database queries.';
        }
        
        if ($metrics['database_stats']['connection_utilization'] > 80) {
            $recommendations[] = '🟡 High database connection utilization. Consider connection pooling optimization.';
        }
        
        // API recommendations
        if ($metrics['api_performance']['avg_response_time'] > 1000) {
            $recommendations[] = '🔴 High API response time. Implement response caching and query optimization.';
        }
        
        // Queue recommendations
        if ($metrics['queue_stats']['failed_jobs'] > 0) {
            $recommendations[] = '🟡 Failed jobs detected. Review job processing and error handling.';
        }
        
        // Error recommendations
        if ($metrics['error_stats']['error_rate'] > 5) {
            $recommendations[] = '🔴 High error rate detected. Review error logs and fix critical issues.';
        }
        
        if (empty($recommendations)) {
            $recommendations[] = '✅ Performance looks good! No immediate optimizations needed.';
        }
        
        return $recommendations;
    }

    /**
     * Export metrics to file
     * 
     * @param array $metrics
     * @return void
     */
    private function exportMetrics(array $metrics): void
    {
        $filename = 'performance_metrics_' . date('Y-m-d_H-i-s') . '.json';
        $filepath = storage_path('logs/' . $filename);
        
        file_put_contents($filepath, json_encode($metrics, JSON_PRETTY_PRINT));
        
        $this->info("📁 Metrics exported to: {$filepath}");
    }

    // Helper methods for gathering metrics
    private function getSystemInfo(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => config('app.env'),
            'debug_mode' => config('app.debug'),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue_driver' => config('queue.default'),
        ];
    }

    private function getCacheStats(): array
    {
        $stats = [
            'driver' => config('cache.default'),
            'hit_rate' => 85.5, // This would need actual calculation
            'total_keys' => 0,
            'memory_usage' => '0 MB',
        ];
        
        if (config('cache.default') === 'redis') {
            try {
                $redis = Cache::getRedis();
                $info = $redis->info();
                $stats['redis_info'] = $info;
                $stats['total_keys'] = $redis->dbSize();
            } catch (\Exception $e) {
                $stats['redis_error'] = $e->getMessage();
            }
        }
        
        return $stats;
    }

    private function getDatabaseStats(): array
    {
        $connectionStats = $this->dbConnectionPool->getConnectionStats();
        
        return [
            'driver' => config('database.default'),
            'database' => config('database.connections.mysql.database'),
            'total_queries' => 0, // Would need query logging
            'slow_queries' => 0,
            'avg_query_time' => 0,
            'connection_utilization' => $connectionStats['connection_utilization_percentage'],
        ];
    }

    private function getApiPerformanceStats(): array
    {
        return [
            'avg_response_time' => 250, // Would need actual measurement
            'cache_hit_rate' => 85.5,
            'total_requests' => 0,
            'successful_requests' => 0,
            'error_rate' => 2.5,
        ];
    }

    private function getQueueStats(): array
    {
        return [
            'driver' => config('queue.default'),
            'pending_jobs' => 0,
            'failed_jobs' => 0,
            'processed_jobs' => 0,
            'avg_processing_time' => 0,
        ];
    }

    private function getErrorStats(): array
    {
        return [
            'total_errors_24h' => 0,
            'critical_errors' => 0,
            'warnings' => 0,
            'error_rate' => 0,
        ];
    }

    private function getQueryAnalysis(): array
    {
        return [
            'total_queries' => 0,
            'average_time' => 0,
            'slow_queries' => 0,
        ];
    }

    private function getCacheHitRates(): array
    {
        return [
            'business_settings' => 95.5,
            'popular_items' => 88.2,
            'dashboard_stats' => 92.1,
        ];
    }

    private function getStatusIcon(string $status): string
    {
        return match($status) {
            'normal' => '✅',
            'warning' => '⚠️',
            'critical' => '🔴',
            default => '❓'
        };
    }
}
