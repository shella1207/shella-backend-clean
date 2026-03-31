<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * MonitorQueues Command
 * 
 * Monitors queue performance and health
 * Provides insights into queue processing and job status
 */
class MonitorQueues extends Command
{
    protected $signature = 'app:monitor-queues {--detailed : Show detailed queue information} {--alert : Send alerts for critical issues}';
    protected $description = 'Monitor queue performance and health';

    public function handle()
    {
        $this->info('📋 Starting queue monitoring...');
        
        $startTime = microtime(true);
        $detailed = $this->option('detailed');
        $alert = $this->option('alert');
        
        try {
            $queueStats = $this->gatherQueueStats();
            
            $this->displayQueueStats($queueStats, $detailed);
            
            if ($alert) {
                $this->checkForAlerts($queueStats);
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $this->info("✅ Queue monitoring completed in {$executionTime}ms");
            
            Log::info('Queue monitoring completed', [
                'execution_time_ms' => $executionTime,
                'queue_stats' => $queueStats
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Queue monitoring failed: {$e->getMessage()}");
            
            Log::error('Queue monitoring failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    /**
     * Gather queue statistics
     */
    private function gatherQueueStats(): array
    {
        $stats = [
            'timestamp' => now()->toISOString(),
            'queue_driver' => config('queue.default'),
            'queues' => [],
            'failed_jobs' => $this->getFailedJobsCount(),
            'processed_jobs' => $this->getProcessedJobsCount(),
            'pending_jobs' => $this->getPendingJobsCount(),
            'queue_health' => 'healthy'
        ];
        
        // Get stats for each queue
        $queues = ['default', 'high-priority', 'low-priority'];
        
        foreach ($queues as $queue) {
            $stats['queues'][$queue] = $this->getQueueStats($queue);
        }
        
        // Determine overall health
        $stats['queue_health'] = $this->determineQueueHealth($stats);
        
        return $stats;
    }

    /**
     * Get failed jobs count
     */
    private function getFailedJobsCount(): int
    {
        try {
            return DB::table('failed_jobs')->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get processed jobs count (from cache or estimate)
     */
    private function getProcessedJobsCount(): int
    {
        return Cache::get('queue_processed_count', 0);
    }

    /**
     * Get pending jobs count
     */
    private function getPendingJobsCount(): int
    {
        $total = 0;
        
        try {
            // This would need to be implemented based on the queue driver
            // For now, we'll estimate based on cache
            $total = Cache::get('queue_pending_count', 0);
        } catch (\Exception $e) {
            // Fallback to 0
        }
        
        return $total;
    }

    /**
     * Get stats for a specific queue
     */
    private function getQueueStats(string $queue): array
    {
        return [
            'name' => $queue,
            'pending_jobs' => $this->getQueuePendingCount($queue),
            'processing_jobs' => $this->getQueueProcessingCount($queue),
            'failed_jobs' => $this->getQueueFailedCount($queue),
            'avg_processing_time' => $this->getQueueAvgProcessingTime($queue),
            'health_status' => $this->getQueueHealthStatus($queue)
        ];
    }

    /**
     * Get pending jobs count for a specific queue
     */
    private function getQueuePendingCount(string $queue): int
    {
        return Cache::get("queue_{$queue}_pending_count", 0);
    }

    /**
     * Get processing jobs count for a specific queue
     */
    private function getQueueProcessingCount(string $queue): int
    {
        return Cache::get("queue_{$queue}_processing_count", 0);
    }

    /**
     * Get failed jobs count for a specific queue
     */
    private function getQueueFailedCount(string $queue): int
    {
        try {
            return DB::table('failed_jobs')
                ->where('queue', $queue)
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get average processing time for a specific queue
     */
    private function getQueueAvgProcessingTime(string $queue): float
    {
        return Cache::get("queue_{$queue}_avg_processing_time", 0.0);
    }

    /**
     * Get health status for a specific queue
     */
    private function getQueueHealthStatus(string $queue): string
    {
        $pendingCount = $this->getQueuePendingCount($queue);
        $failedCount = $this->getQueueFailedCount($queue);
        
        if ($failedCount > 10) {
            return 'critical';
        } elseif ($pendingCount > 100) {
            return 'warning';
        } else {
            return 'healthy';
        }
    }

    /**
     * Determine overall queue health
     */
    private function determineQueueHealth(array $stats): string
    {
        $totalFailed = $stats['failed_jobs'];
        $totalPending = $stats['pending_jobs'];
        
        if ($totalFailed > 20) {
            return 'critical';
        } elseif ($totalFailed > 5 || $totalPending > 200) {
            return 'warning';
        } else {
            return 'healthy';
        }
    }

    /**
     * Display queue statistics
     */
    private function displayQueueStats(array $stats, bool $detailed): void
    {
        $this->newLine();
        $this->info('📊 QUEUE STATISTICS');
        $this->info('==================');
        
        // Overall stats
        $this->displayOverallStats($stats);
        
        // Queue-specific stats
        $this->displayQueueSpecificStats($stats, $detailed);
        
        // Health status
        $this->displayHealthStatus($stats);
    }

    /**
     * Display overall statistics
     */
    private function displayOverallStats(array $stats): void
    {
        $this->newLine();
        $this->info('📈 OVERALL STATISTICS');
        $this->line('Queue Driver: ' . $stats['queue_driver']);
        $this->line('Total Pending Jobs: ' . $stats['pending_jobs']);
        $this->line('Total Failed Jobs: ' . $stats['failed_jobs']);
        $this->line('Total Processed Jobs: ' . $stats['processed_jobs']);
        $this->line('Overall Health: ' . $this->getHealthIcon($stats['queue_health']) . ' ' . $stats['queue_health']);
    }

    /**
     * Display queue-specific statistics
     */
    private function displayQueueSpecificStats(array $stats, bool $detailed): void
    {
        $this->newLine();
        $this->info('🔍 QUEUE DETAILS');
        
        foreach ($stats['queues'] as $queueName => $queueStats) {
            $this->line("Queue: {$queueName}");
            $this->line("  Pending: {$queueStats['pending_jobs']}");
            $this->line("  Processing: {$queueStats['processing_jobs']}");
            $this->line("  Failed: {$queueStats['failed_jobs']}");
            $this->line("  Health: " . $this->getHealthIcon($queueStats['health_status']) . " {$queueStats['health_status']}");
            
            if ($detailed) {
                $this->line("  Avg Processing Time: " . round($queueStats['avg_processing_time'], 2) . "s");
            }
            
            $this->newLine();
        }
    }

    /**
     * Display health status
     */
    private function displayHealthStatus(array $stats): void
    {
        $this->newLine();
        $this->info('🏥 HEALTH STATUS');
        
        $health = $stats['queue_health'];
        $icon = $this->getHealthIcon($health);
        
        switch ($health) {
            case 'healthy':
                $this->line("{$icon} All queues are healthy and processing normally");
                break;
                
            case 'warning':
                $this->line("{$icon} Some queues have warnings - monitor closely");
                break;
                
            case 'critical':
                $this->line("{$icon} Critical issues detected - immediate attention required");
                break;
        }
    }

    /**
     * Check for alerts
     */
    private function checkForAlerts(array $stats): void
    {
        $alerts = [];
        
        // Check for critical failed jobs
        if ($stats['failed_jobs'] > 20) {
            $alerts[] = "Critical: {$stats['failed_jobs']} failed jobs detected";
        }
        
        // Check for high pending jobs
        if ($stats['pending_jobs'] > 200) {
            $alerts[] = "Warning: {$stats['pending_jobs']} pending jobs in queue";
        }
        
        // Check individual queue health
        foreach ($stats['queues'] as $queueName => $queueStats) {
            if ($queueStats['health_status'] === 'critical') {
                $alerts[] = "Critical: {$queueName} queue has critical issues";
            }
        }
        
        if (!empty($alerts)) {
            $this->newLine();
            $this->warn('🚨 ALERTS DETECTED:');
            
            foreach ($alerts as $alert) {
                $this->warn("  • {$alert}");
            }
            
            // Log alerts
            Log::warning('Queue monitoring alerts', [
                'alerts' => $alerts,
                'queue_stats' => $stats
            ]);
        }
    }

    /**
     * Get health icon
     */
    private function getHealthIcon(string $health): string
    {
        return match($health) {
            'healthy' => '✅',
            'warning' => '⚠️',
            'critical' => '🔴',
            default => '❓'
        };
    }
}
