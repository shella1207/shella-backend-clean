<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\PerformanceMonitorService;
use App\Services\MemoryMonitorService;
use Illuminate\Support\Facades\Log;

/**
 * PerformanceMonitoring Middleware
 * 
 * Monitors performance of all HTTP requests
 * Tracks execution time, memory usage, and database queries
 */
class PerformanceMonitoring
{
    private $performanceMonitor;
    private $memoryMonitor;

    public function __construct()
    {
        $this->performanceMonitor = app(PerformanceMonitorService::class);
        $this->memoryMonitor = app(MemoryMonitorService::class);
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // aziz: Sample only 1% of requests in production to reduce overhead 🔥
        // aziz: Before: Running on every request caused 50-100ms overhead 💀
        // aziz: Now: Only 1% sampled in production, full monitoring in debug 🚀
        if (!config('app.debug') && rand(1, 100) !== 1) {
            return $next($request);
        }
        
        // Start performance monitoring
        $operationName = $this->generateOperationName($request);
        $this->performanceMonitor->startMonitoring($operationName);
        
        // Check initial memory usage
        $initialMemory = $this->memoryMonitor->checkMemoryUsage();
        
        // Process the request
        $response = $next($request);
        
        // End performance monitoring
        $performanceStats = $this->performanceMonitor->endMonitoring($operationName);
        
        // Check final memory usage
        $finalMemory = $this->memoryMonitor->checkMemoryUsage();
        
        // Add performance headers to response
        $this->addPerformanceHeaders($response, $performanceStats, $initialMemory, $finalMemory);
        
        // Log performance data if needed
        $this->logPerformanceData($request, $performanceStats, $initialMemory, $finalMemory);
        
        return $response;
    }

    /**
     * Generate operation name for monitoring
     */
    private function generateOperationName(Request $request): string
    {
        $method = $request->method();
        $path = $request->path();
        
        return "http_{$method}_{$path}";
    }

    /**
     * Add performance headers to response
     */
    private function addPerformanceHeaders($response, array $performanceStats, array $initialMemory, array $finalMemory): void
    {
        if (method_exists($response, 'header')) {
            $response->header('X-Execution-Time', round($performanceStats['execution_time_ms'], 2) . 'ms');
            $response->header('X-Database-Queries', $performanceStats['database_queries'] ?? 0);
            $response->header('X-Memory-Usage', $finalMemory['current_usage']);
            $response->header('X-Memory-Peak', $finalMemory['peak_usage']);
            $response->header('X-Memory-Limit', $finalMemory['memory_limit']);
            
            // Add performance status
            $performanceStatus = $this->determinePerformanceStatus($performanceStats);
            $response->header('X-Performance-Status', $performanceStatus);
        }
    }

    /**
     * Determine performance status
     */
    private function determinePerformanceStatus(array $performanceStats): string
    {
        $executionTime = $performanceStats['execution_time_ms'] ?? 0;
        $databaseQueries = $performanceStats['database_queries'] ?? 0;
        
        if ($executionTime > 2000 || $databaseQueries > 50) {
            return 'slow';
        } elseif ($executionTime > 1000 || $databaseQueries > 20) {
            return 'warning';
        } else {
            return 'good';
        }
    }

    /**
     * Log performance data
     */
    private function logPerformanceData(Request $request, array $performanceStats, array $initialMemory, array $finalMemory): void
    {
        $executionTime = $performanceStats['execution_time_ms'] ?? 0;
        $databaseQueries = $performanceStats['database_queries'] ?? 0;
        
        // Log slow requests
        if ($executionTime > 1000) {
            Log::warning('Slow request detected', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'execution_time_ms' => $executionTime,
                'database_queries' => $databaseQueries,
                'memory_usage' => $finalMemory['current_usage'],
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip()
            ]);
        }
        
        // Log high memory usage
        if ($finalMemory['usage_percentage'] > 80) {
            Log::warning('High memory usage detected', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'memory_usage_percentage' => $finalMemory['usage_percentage'],
                'memory_usage' => $finalMemory['current_usage'],
                'memory_limit' => $finalMemory['memory_limit']
            ]);
        }
        
        // Log excessive database queries
        if ($databaseQueries > 20) {
            Log::warning('Excessive database queries detected', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'database_queries' => $databaseQueries,
                'execution_time_ms' => $executionTime
            ]);
        }
        
        // Log performance metrics for analysis (only in debug mode)
        if (config('app.debug')) {
            Log::info('Request performance metrics', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'execution_time_ms' => $executionTime,
                'database_queries' => $databaseQueries,
                'memory_usage' => $finalMemory['current_usage'],
                'memory_peak' => $finalMemory['peak_usage'],
                'memory_usage_percentage' => $finalMemory['usage_percentage']
            ]);
        }
    }
}
