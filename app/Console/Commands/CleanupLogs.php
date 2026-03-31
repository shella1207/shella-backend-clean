<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * CleanupLogs Command
 * 
 * Cleans up old logs and optimizes log storage
 * Prevents log files from growing too large
 */
class CleanupLogs extends Command
{
    protected $signature = 'app:cleanup-logs {--days=30 : Number of days to keep logs} {--type=all : Type of logs to cleanup (laravel, queue, performance, all)}';
    protected $description = 'Clean up old logs and optimize log storage';

    public function handle()
    {
        $this->info('🧹 Starting log cleanup process...');
        
        $startTime = microtime(true);
        $days = (int) $this->option('days');
        $type = $this->option('type');
        
        try {
            $cleanupStats = [
                'laravel_logs' => 0,
                'queue_logs' => 0,
                'performance_logs' => 0,
                'temp_files' => 0,
                'cache_logs' => 0,
                'total_size_freed' => 0
            ];
            
            switch ($type) {
                case 'laravel':
                    $cleanupStats['laravel_logs'] = $this->cleanupLaravelLogs($days);
                    break;
                    
                case 'queue':
                    $cleanupStats['queue_logs'] = $this->cleanupQueueLogs($days);
                    break;
                    
                case 'performance':
                    $cleanupStats['performance_logs'] = $this->cleanupPerformanceLogs($days);
                    break;
                    
                case 'all':
                default:
                    $cleanupStats = $this->cleanupAllLogs($days);
                    break;
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $this->displayCleanupResults($cleanupStats, $executionTime);
            
            Log::info('Log cleanup completed', [
                'type' => $type,
                'days' => $days,
                'execution_time_ms' => $executionTime,
                'cleanup_stats' => $cleanupStats
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Log cleanup failed: {$e->getMessage()}");
            
            Log::error('Log cleanup failed', [
                'type' => $type,
                'days' => $days,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    /**
     * Cleanup all types of logs
     */
    private function cleanupAllLogs(int $days): array
    {
        $this->info('📊 Cleaning up all log types...');
        
        $stats = [
            'laravel_logs' => $this->cleanupLaravelLogs($days),
            'queue_logs' => $this->cleanupQueueLogs($days),
            'performance_logs' => $this->cleanupPerformanceLogs($days),
            'temp_files' => $this->cleanupTempFiles($days),
            'cache_logs' => $this->cleanupCacheLogs($days),
            'total_size_freed' => 0
        ];
        
        // Calculate total size freed
        $stats['total_size_freed'] = array_sum([
            $stats['laravel_logs']['size_freed'] ?? 0,
            $stats['queue_logs']['size_freed'] ?? 0,
            $stats['performance_logs']['size_freed'] ?? 0,
            $stats['temp_files']['size_freed'] ?? 0,
            $stats['cache_logs']['size_freed'] ?? 0
        ]);
        
        return $stats;
    }

    /**
     * Cleanup Laravel logs
     */
    private function cleanupLaravelLogs(int $days): array
    {
        $this->line('  📝 Cleaning up Laravel logs...');
        
        $logPath = storage_path('logs');
        $cutoffDate = now()->subDays($days);
        $filesRemoved = 0;
        $sizeFreed = 0;
        
        if (File::exists($logPath)) {
            $files = File::files($logPath);
            
            foreach ($files as $file) {
                $filePath = $file->getPathname();
                $fileName = $file->getFilename();
                
                // Skip current log file
                if ($fileName === 'laravel.log') {
                    continue;
                }
                
                $fileModified = File::lastModified($filePath);
                $fileDate = \Carbon\Carbon::createFromTimestamp($fileModified);
                
                if ($fileDate->lt($cutoffDate)) {
                    $fileSize = File::size($filePath);
                    
                    if (File::delete($filePath)) {
                        $filesRemoved++;
                        $sizeFreed += $fileSize;
                        $this->line("    🗑️ Removed: {$fileName} (" . $this->formatBytes($fileSize) . ")");
                    }
                }
            }
        }
        
        $this->line("  ✅ Laravel logs cleanup completed: {$filesRemoved} files removed");
        
        return [
            'files_removed' => $filesRemoved,
            'size_freed' => $sizeFreed
        ];
    }

    /**
     * Cleanup queue logs
     */
    private function cleanupQueueLogs(int $days): array
    {
        $this->line('  📋 Cleaning up queue logs...');
        
        $logPath = storage_path('logs/queue');
        $cutoffDate = now()->subDays($days);
        $filesRemoved = 0;
        $sizeFreed = 0;
        
        if (File::exists($logPath)) {
            $files = File::files($logPath);
            
            foreach ($files as $file) {
                $filePath = $file->getPathname();
                $fileName = $file->getFilename();
                
                $fileModified = File::lastModified($filePath);
                $fileDate = \Carbon\Carbon::createFromTimestamp($fileModified);
                
                if ($fileDate->lt($cutoffDate)) {
                    $fileSize = File::size($filePath);
                    
                    if (File::delete($filePath)) {
                        $filesRemoved++;
                        $sizeFreed += $fileSize;
                        $this->line("    🗑️ Removed: {$fileName} (" . $this->formatBytes($fileSize) . ")");
                    }
                }
            }
        }
        
        $this->line("  ✅ Queue logs cleanup completed: {$filesRemoved} files removed");
        
        return [
            'files_removed' => $filesRemoved,
            'size_freed' => $sizeFreed
        ];
    }

    /**
     * Cleanup performance logs
     */
    private function cleanupPerformanceLogs(int $days): array
    {
        $this->line('  📊 Cleaning up performance logs...');
        
        $logPath = storage_path('logs/performance');
        $cutoffDate = now()->subDays($days);
        $filesRemoved = 0;
        $sizeFreed = 0;
        
        if (File::exists($logPath)) {
            $files = File::files($logPath);
            
            foreach ($files as $file) {
                $filePath = $file->getPathname();
                $fileName = $file->getFilename();
                
                $fileModified = File::lastModified($filePath);
                $fileDate = \Carbon\Carbon::createFromTimestamp($fileModified);
                
                if ($fileDate->lt($cutoffDate)) {
                    $fileSize = File::size($filePath);
                    
                    if (File::delete($filePath)) {
                        $filesRemoved++;
                        $sizeFreed += $fileSize;
                        $this->line("    🗑️ Removed: {$fileName} (" . $this->formatBytes($fileSize) . ")");
                    }
                }
            }
        }
        
        $this->line("  ✅ Performance logs cleanup completed: {$filesRemoved} files removed");
        
        return [
            'files_removed' => $filesRemoved,
            'size_freed' => $sizeFreed
        ];
    }

    /**
     * Cleanup temporary files
     */
    private function cleanupTempFiles(int $days): array
    {
        $this->line('  🗂️ Cleaning up temporary files...');
        
        $tempPath = storage_path('app/temp');
        $cutoffDate = now()->subDays($days);
        $filesRemoved = 0;
        $sizeFreed = 0;
        
        if (File::exists($tempPath)) {
            $files = File::allFiles($tempPath);
            
            foreach ($files as $file) {
                $filePath = $file->getPathname();
                $fileName = $file->getFilename();
                
                $fileModified = File::lastModified($filePath);
                $fileDate = \Carbon\Carbon::createFromTimestamp($fileModified);
                
                if ($fileDate->lt($cutoffDate)) {
                    $fileSize = File::size($filePath);
                    
                    if (File::delete($filePath)) {
                        $filesRemoved++;
                        $sizeFreed += $fileSize;
                        $this->line("    🗑️ Removed: {$fileName} (" . $this->formatBytes($fileSize) . ")");
                    }
                }
            }
        }
        
        $this->line("  ✅ Temporary files cleanup completed: {$filesRemoved} files removed");
        
        return [
            'files_removed' => $filesRemoved,
            'size_freed' => $sizeFreed
        ];
    }

    /**
     * Cleanup cache logs
     */
    private function cleanupCacheLogs(int $days): array
    {
        $this->line('  🗄️ Cleaning up cache logs...');
        
        $cachePath = storage_path('framework/cache');
        $cutoffDate = now()->subDays($days);
        $filesRemoved = 0;
        $sizeFreed = 0;
        
        if (File::exists($cachePath)) {
            $files = File::allFiles($cachePath);
            
            foreach ($files as $file) {
                $filePath = $file->getPathname();
                $fileName = $file->getFilename();
                
                // Skip cache data files
                if (str_contains($fileName, 'data')) {
                    continue;
                }
                
                $fileModified = File::lastModified($filePath);
                $fileDate = \Carbon\Carbon::createFromTimestamp($fileModified);
                
                if ($fileDate->lt($cutoffDate)) {
                    $fileSize = File::size($filePath);
                    
                    if (File::delete($filePath)) {
                        $filesRemoved++;
                        $sizeFreed += $fileSize;
                        $this->line("    🗑️ Removed: {$fileName} (" . $this->formatBytes($fileSize) . ")");
                    }
                }
            }
        }
        
        $this->line("  ✅ Cache logs cleanup completed: {$filesRemoved} files removed");
        
        return [
            'files_removed' => $filesRemoved,
            'size_freed' => $sizeFreed
        ];
    }

    /**
     * Display cleanup results
     */
    private function displayCleanupResults(array $stats, float $executionTime): void
    {
        $this->newLine();
        $this->info('📊 CLEANUP RESULTS');
        $this->info('=================');
        
        $this->line('Laravel Logs: ' . ($stats['laravel_logs']['files_removed'] ?? 0) . ' files removed');
        $this->line('Queue Logs: ' . ($stats['queue_logs']['files_removed'] ?? 0) . ' files removed');
        $this->line('Performance Logs: ' . ($stats['performance_logs']['files_removed'] ?? 0) . ' files removed');
        $this->line('Temporary Files: ' . ($stats['temp_files']['files_removed'] ?? 0) . ' files removed');
        $this->line('Cache Logs: ' . ($stats['cache_logs']['files_removed'] ?? 0) . ' files removed');
        
        $this->newLine();
        $this->info('💾 STORAGE FREED');
        $this->line('Total Size Freed: ' . $this->formatBytes($stats['total_size_freed']));
        $this->line('Execution Time: ' . $executionTime . 'ms');
        
        $this->newLine();
        $this->info('✅ Log cleanup completed successfully!');
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
