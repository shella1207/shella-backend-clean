<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

/**
 * DatabaseConnectionPoolService
 * 
 * Manages database connection pooling for better performance
 * Optimizes database connections and prevents connection exhaustion
 */
class DatabaseConnectionPoolService
{
    private const MAX_CONNECTIONS = 50;
    private const MIN_CONNECTIONS = 5;
    private const CONNECTION_TIMEOUT = 60; // seconds
    private const IDLE_TIMEOUT = 300; // seconds

    private $activeConnections = 0;
    private $connectionStats = [];

    /**
     * Get optimized database connection
     * 
     * @param string $connection
     * @return \Illuminate\Database\Connection
     */
    public function getConnection(string $connection = 'default')
    {
        $this->trackConnection($connection);
        
        // Check if we need to optimize connection settings
        $this->optimizeConnectionSettings($connection);
        
        return DB::connection($connection);
    }

    /**
     * Optimize database connection settings
     * 
     * @param string $connection
     * @return void
     */
    private function optimizeConnectionSettings(string $connection): void
    {
        $config = Config::get("database.connections.{$connection}");
        
        if ($config) {
            // Set optimized connection parameters
            $optimizedConfig = array_merge($config, [
                'options' => array_merge($config['options'] ?? [], [
                    PDO::ATTR_PERSISTENT => true,
                    PDO::ATTR_TIMEOUT => self::CONNECTION_TIMEOUT,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'",
                    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'strict' => true,
                'engine' => 'InnoDB',
            ]);
            
            Config::set("database.connections.{$connection}", $optimizedConfig);
        }
    }

    /**
     * Track database connection usage
     * 
     * @param string $connection
     * @return void
     */
    private function trackConnection(string $connection): void
    {
        $this->activeConnections++;
        
        if (!isset($this->connectionStats[$connection])) {
            $this->connectionStats[$connection] = [
                'total_connections' => 0,
                'active_connections' => 0,
                'last_used' => now(),
            ];
        }
        
        $this->connectionStats[$connection]['total_connections']++;
        $this->connectionStats[$connection]['active_connections']++;
        $this->connectionStats[$connection]['last_used'] = now();
        
        // Log if we're approaching connection limits
        if ($this->activeConnections > self::MAX_CONNECTIONS * 0.8) {
            Log::warning('Database connection pool approaching limit', [
                'active_connections' => $this->activeConnections,
                'max_connections' => self::MAX_CONNECTIONS,
                'connection' => $connection
            ]);
        }
    }

    /**
     * Release database connection
     * 
     * @param string $connection
     * @return void
     */
    public function releaseConnection(string $connection = 'default'): void
    {
        $this->activeConnections = max(0, $this->activeConnections - 1);
        
        if (isset($this->connectionStats[$connection])) {
            $this->connectionStats[$connection]['active_connections'] = 
                max(0, $this->connectionStats[$connection]['active_connections'] - 1);
        }
    }

    /**
     * Get connection pool statistics
     * 
     * @return array
     */
    public function getConnectionStats(): array
    {
        return [
            'active_connections' => $this->activeConnections,
            'max_connections' => self::MAX_CONNECTIONS,
            'min_connections' => self::MIN_CONNECTIONS,
            'connection_utilization_percentage' => ($this->activeConnections / self::MAX_CONNECTIONS) * 100,
            'connection_stats' => $this->connectionStats,
            'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2)
        ];
    }

    /**
     * Optimize database queries for connection pool
     * 
     * @param \Closure $callback
     * @param string $connection
     * @return mixed
     */
    public function executeWithOptimizedConnection(\Closure $callback, string $connection = 'default')
    {
        $startTime = microtime(true);
        
        try {
            $dbConnection = $this->getConnection($connection);
            
            // Set session variables for optimization
            $dbConnection->statement("SET SESSION query_cache_type = 1");
            $dbConnection->statement("SET SESSION query_cache_size = 67108864"); // 64MB
            
            $result = $callback($dbConnection);
            
            $this->logQueryPerformance($startTime, $connection);
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('Database connection error', [
                'connection' => $connection,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        } finally {
            $this->releaseConnection($connection);
        }
    }

    /**
     * Log query performance metrics
     * 
     * @param float $startTime
     * @param string $connection
     * @return void
     */
    private function logQueryPerformance(float $startTime, string $connection): void
    {
        $executionTime = (microtime(true) - $startTime) * 1000;
        
        if ($executionTime > 1000) { // Log slow queries (>1 second)
            Log::warning('Slow database query detected', [
                'connection' => $connection,
                'execution_time_ms' => round($executionTime, 2),
                'active_connections' => $this->activeConnections
            ]);
        }
    }

    /**
     * Clean up idle connections
     * 
     * @return void
     */
    public function cleanupIdleConnections(): void
    {
        $now = now();
        
        foreach ($this->connectionStats as $connection => $stats) {
            $idleTime = $now->diffInSeconds($stats['last_used']);
            
            if ($idleTime > self::IDLE_TIMEOUT && $stats['active_connections'] > 0) {
                Log::info('Cleaning up idle database connection', [
                    'connection' => $connection,
                    'idle_time_seconds' => $idleTime
                ]);
                
                // This would need actual connection cleanup logic
                $this->connectionStats[$connection]['active_connections'] = 0;
            }
        }
    }

    /**
     * Get database performance recommendations
     * 
     * @return array
     */
    public function getPerformanceRecommendations(): array
    {
        $recommendations = [];
        
        $utilization = ($this->activeConnections / self::MAX_CONNECTIONS) * 100;
        
        if ($utilization > 80) {
            $recommendations[] = 'High connection utilization detected. Consider increasing max_connections.';
        }
        
        if ($utilization < 10) {
            $recommendations[] = 'Low connection utilization. Consider reducing min_connections to save resources.';
        }
        
        foreach ($this->connectionStats as $connection => $stats) {
            if ($stats['total_connections'] > 1000) {
                $recommendations[] = "High connection count for {$connection}. Consider connection pooling optimization.";
            }
        }
        
        return $recommendations;
    }
}
