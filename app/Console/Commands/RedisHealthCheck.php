<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\RedisMonitoringService;
use Illuminate\Support\Facades\Log;

/**
 * Redis Health Check Command
 * 
 * This command performs comprehensive health checks on Redis connections
 * and provides detailed status information and performance metrics.
 * 
 * Usage:
 * php artisan redis:health-check
 * php artisan redis:health-check --detailed
 * php artisan redis:health-check --cleanup
 */
class RedisHealthCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redis:health-check 
                            {--detailed : Show detailed metrics}
                            {--cleanup : Perform cleanup operations}
                            {--performance : Run performance test}
                            {--monitor : Continuous monitoring mode}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Redis health and performance metrics';

    /**
     * Redis monitoring service instance
     *
     * @var RedisMonitoringService
     */
    private $redisMonitoring;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(RedisMonitoringService $redisMonitoring)
    {
        parent::__construct();
        $this->redisMonitoring = $redisMonitoring;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🔍 Starting Redis Health Check...');
        $this->newLine();

        try {
            // Basic health check
            $health = $this->redisMonitoring->checkHealth();
            
            if ($health['status'] === 'unhealthy') {
                $this->error('❌ Redis is unhealthy: ' . $health['error']);
                return 1;
            }

            $this->displayHealthStatus($health);

            // Detailed metrics
            if ($this->option('detailed')) {
                $this->displayDetailedMetrics();
            }

            // Performance test
            if ($this->option('performance')) {
                $this->runPerformanceTest();
            }

            // Cleanup operations
            if ($this->option('cleanup')) {
                $this->runCleanup();
            }

            // Continuous monitoring
            if ($this->option('monitor')) {
                $this->runContinuousMonitoring();
            }

            $this->newLine();
            $this->info('✅ Redis health check completed successfully!');
            
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Redis health check failed: ' . $e->getMessage());
            Log::error('Redis health check command failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display health status
     *
     * @param array $health Health data
     * @return void
     */
    private function displayHealthStatus(array $health): void
    {
        $status = $health['status'] === 'healthy' ? '✅ Healthy' : '❌ Unhealthy';
        
        $this->info("Status: $status");
        $this->line("Response Time: {$health['response_time_ms']}ms");
        $this->line("Memory Usage: {$health['memory_usage']['used_human']} ({$health['memory_usage']['percentage']}%)");
        $this->line("Connections: {$health['connection_count']}");
        $this->line("Keys: {$health['key_count']}");
        $this->line("Uptime: {$this->formatUptime($health['uptime_seconds'])}");
        $this->line("Version: {$health['redis_version']}");

        if (isset($health['warnings']) && !empty($health['warnings'])) {
            $this->newLine();
            $this->warn('⚠️  Warnings:');
            foreach ($health['warnings'] as $warning) {
                $this->warn("  - $warning");
            }
        }
    }

    /**
     * Display detailed metrics
     *
     * @return void
     */
    private function displayDetailedMetrics(): void
    {
        $this->newLine();
        $this->info('📊 Detailed Metrics:');
        
        $metrics = $this->redisMonitoring->getMetrics();
        
        if (isset($metrics['error'])) {
            $this->error('Failed to get metrics: ' . $metrics['error']);
            return;
        }

        $this->line("Operations/sec: {$metrics['operations_per_second']}");
        $this->line("Total Commands: {$metrics['total_commands_processed']}");
        $this->line("Cache Hit Rate: {$metrics['hit_rate']}%");
        $this->line("Connected Clients: {$metrics['connected_clients']}");
        $this->line("Blocked Clients: {$metrics['blocked_clients']}");
        $this->line("CPU System: {$metrics['used_cpu_sys']}s");
        $this->line("CPU User: {$metrics['used_cpu_user']}s");
    }

    /**
     * Run performance test
     *
     * @return void
     */
    private function runPerformanceTest(): void
    {
        $this->newLine();
        $this->info('🚀 Running Performance Test...');
        
        $iterations = 1000;
        $this->line("Testing with $iterations operations...");
        
        $results = $this->redisMonitoring->performanceTest($iterations);
        
        if (isset($results['error'])) {
            $this->error('Performance test failed: ' . $results['error']);
            return;
        }

        $this->line("SET Operations/sec: {$results['set_operations_per_second']}");
        $this->line("GET Operations/sec: {$results['get_operations_per_second']}");
        $this->line("Total Time: {$results['total_time']}s");
    }

    /**
     * Run cleanup operations
     *
     * @return void
     */
    private function runCleanup(): void
    {
        $this->newLine();
        $this->info('🧹 Running Cleanup Operations...');
        
        $results = $this->redisMonitoring->cleanup();
        
        if (isset($results['error'])) {
            $this->error('Cleanup failed: ' . $results['error']);
            return;
        }

        $this->line("Keys before: {$results['keys_before']}");
        $this->line("Keys after: {$results['keys_after']}");
        $this->line("Keys removed: {$results['keys_removed']}");
        
        if (isset($results['cache_cleared'])) {
            $this->line("Cache cleared: Yes");
        }
    }

    /**
     * Run continuous monitoring
     *
     * @return void
     */
    private function runContinuousMonitoring(): void
    {
        $this->newLine();
        $this->info('📡 Starting Continuous Monitoring (Press Ctrl+C to stop)...');
        
        while (true) {
            $health = $this->redisMonitoring->checkHealth();
            
            $timestamp = now()->format('Y-m-d H:i:s');
            $status = $health['status'] === 'healthy' ? '✅' : '❌';
            $memory = $health['memory_usage']['percentage'] ?? 0;
            $connections = $health['connection_count'] ?? 0;
            $keys = $health['key_count'] ?? 0;
            
            $this->line("[$timestamp] $status Memory: {$memory}% | Connections: $connections | Keys: $keys");
            
            sleep(5);
        }
    }

    /**
     * Format uptime in human readable format
     *
     * @param int $seconds Uptime in seconds
     * @return string Formatted uptime
     */
    private function formatUptime(int $seconds): string
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        
        if ($days > 0) {
            return "{$days}d {$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h {$minutes}m";
        } else {
            return "{$minutes}m";
        }
    }
}
