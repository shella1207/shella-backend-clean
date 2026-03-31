<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DatabaseConnectionPoolService;
use App\Services\MemoryMonitorService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * CleanupConnections Command
 * 
 * Cleans up database connections and optimizes connection pooling
 * Prevents connection leaks and improves database performance
 */
class CleanupConnections extends Command
{
    protected $signature = 'app:cleanup-connections {--force : Force cleanup even if connections are active}';
    protected $description = 'Clean up database connections and optimize connection pooling';

    private $dbConnectionPool;
    private $memoryMonitor;

    public function __construct()
    {
        parent::__construct();
        
        $this->dbConnectionPool = app(DatabaseConnectionPoolService::class);
        $this->memoryMonitor = app(MemoryMonitorService::class);
    }

    public function handle()
    {
        $this->info('🔗 Starting database connection cleanup...');
        
        $startTime = microtime(true);
        $force = $this->option('force');
        
        try {
            // Get current connection stats
            $stats = $this->dbConnectionPool->getConnectionStats();
            
            $this->info("📊 Current connection stats:");
            $this->line("  Active connections: {$stats['active_connections']}");
            $this->line("  Max connections: {$stats['max_connections']}");
            $this->line("  Utilization: " . round($stats['connection_utilization_percentage'], 2) . "%");
            
            // Cleanup idle connections
            $this->cleanupIdleConnections($force);
            
            // Optimize memory usage
            $this->optimizeMemory();
            
            // Get updated stats
            $updatedStats = $this->dbConnectionPool->getConnectionStats();
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $this->info("✅ Connection cleanup completed in {$executionTime}ms");
            $this->info("📊 Updated connection stats:");
            $this->line("  Active connections: {$updatedStats['active_connections']}");
            $this->line("  Utilization: " . round($updatedStats['connection_utilization_percentage'], 2) . "%");
            
            // Display recommendations
            $this->displayRecommendations();
            
            Log::info('Database connection cleanup completed', [
                'execution_time_ms' => $executionTime,
                'before_connections' => $stats['active_connections'],
                'after_connections' => $updatedStats['active_connections'],
                'force_cleanup' => $force
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Connection cleanup failed: {$e->getMessage()}");
            
            Log::error('Database connection cleanup failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    /**
     * Cleanup idle connections
     */
    private function cleanupIdleConnections(bool $force): void
    {
        $this->line('🧹 Cleaning up idle connections...');
        
        $cleanedCount = 0;
        
        // Get connection stats for each connection type
        $connectionStats = $this->dbConnectionPool->getConnectionStats();
        
        foreach ($connectionStats['connection_stats'] ?? [] as $connectionName => $stats) {
            if ($stats['active_connections'] > 0) {
                if ($force || $this->isConnectionIdle($stats)) {
                    $this->line("  🔄 Cleaning up {$connectionName} connection...");
                    
                    try {
                        // Release the connection
                        $this->dbConnectionPool->releaseConnection($connectionName);
                        $cleanedCount++;
                        
                        $this->line("  ✅ {$connectionName} connection cleaned");
                        
                    } catch (\Exception $e) {
                        $this->warn("  ⚠️ Failed to cleanup {$connectionName}: {$e->getMessage()}");
                    }
                } else {
                    $this->line("  ⏸️ {$connectionName} connection is active, skipping");
                }
            }
        }
        
        if ($cleanedCount > 0) {
            $this->info("✅ Cleaned up {$cleanedCount} idle connections");
        } else {
            $this->info("ℹ️ No idle connections found to cleanup");
        }
    }

    /**
     * Check if connection is idle
     */
    private function isConnectionIdle(array $stats): bool
    {
        $lastUsed = $stats['last_used'] ?? now();
        $idleTime = now()->diffInSeconds($lastUsed);
        
        // Consider connection idle if not used for more than 5 minutes
        return $idleTime > 300;
    }

    /**
     * Optimize memory usage
     */
    private function optimizeMemory(): void
    {
        $this->line('💾 Optimizing memory usage...');
        
        try {
            // Check current memory usage
            $memoryStats = $this->memoryMonitor->checkMemoryUsage();
            
            $this->line("  Current memory usage: {$memoryStats['current_usage']}");
            $this->line("  Memory usage percentage: " . round($memoryStats['usage_percentage'], 2) . "%");
            
            // Optimize memory if usage is high
            if ($memoryStats['usage_percentage'] > 70) {
                $this->line("  🔄 High memory usage detected, optimizing...");
                
                $this->memoryMonitor->optimizeMemory();
                
                $this->line("  ✅ Memory optimization completed");
            } else {
                $this->line("  ℹ️ Memory usage is normal, no optimization needed");
            }
            
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Memory optimization failed: {$e->getMessage()}");
        }
    }

    /**
     * Display performance recommendations
     */
    private function displayRecommendations(): void
    {
        $this->newLine();
        $this->info('💡 Performance Recommendations:');
        
        $recommendations = $this->dbConnectionPool->getPerformanceRecommendations();
        
        if (empty($recommendations)) {
            $this->line("  ✅ No immediate optimizations needed");
        } else {
            foreach ($recommendations as $index => $recommendation) {
                $this->line("  " . ($index + 1) . ". {$recommendation}");
            }
        }
    }
}
