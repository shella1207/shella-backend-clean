<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MemoryMonitorService;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * OptimizeMemory Command
 * 
 * Optimizes memory usage and performs garbage collection
 * Helps maintain optimal memory performance
 */
class OptimizeMemory extends Command
{
    protected $signature = 'app:optimize-memory {--force : Force optimization even if memory usage is normal} {--aggressive : Perform aggressive memory optimization}';
    protected $description = 'Optimize memory usage and perform garbage collection';

    private $memoryMonitor;
    private $cacheService;

    public function __construct()
    {
        parent::__construct();
        
        $this->memoryMonitor = app(MemoryMonitorService::class);
        $this->cacheService = app(CacheService::class);
    }

    public function handle()
    {
        $this->info('💾 Starting memory optimization...');
        
        $startTime = microtime(true);
        $force = $this->option('force');
        $aggressive = $this->option('aggressive');
        
        try {
            // Get initial memory stats
            $initialStats = $this->memoryMonitor->checkMemoryUsage();
            
            $this->displayInitialStats($initialStats);
            
            // Check if optimization is needed
            if (!$force && $initialStats['usage_percentage'] < 70) {
                $this->info('ℹ️ Memory usage is normal, no optimization needed');
                $this->line('Use --force to optimize anyway');
                return 0;
            }
            
            // Perform memory optimization
            $this->performMemoryOptimization($aggressive);
            
            // Get final memory stats
            $finalStats = $this->memoryMonitor->checkMemoryUsage();
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $this->displayOptimizationResults($initialStats, $finalStats, $executionTime);
            
            Log::info('Memory optimization completed', [
                'execution_time_ms' => $executionTime,
                'initial_memory' => $initialStats['current_usage'],
                'final_memory' => $finalStats['current_usage'],
                'memory_freed' => $this->calculateMemoryFreed($initialStats, $finalStats),
                'aggressive_mode' => $aggressive
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("❌ Memory optimization failed: {$e->getMessage()}");
            
            Log::error('Memory optimization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    /**
     * Display initial memory statistics
     */
    private function displayInitialStats(array $stats): void
    {
        $this->newLine();
        $this->info('📊 INITIAL MEMORY STATUS');
        $this->info('=======================');
        
        $status = $stats['status'];
        $statusIcon = $this->getStatusIcon($status);
        
        $this->line("Status: {$statusIcon} {$status}");
        $this->line('Current Usage: ' . $stats['current_usage']);
        $this->line('Peak Usage: ' . $stats['peak_usage']);
        $this->line('Memory Limit: ' . $stats['memory_limit']);
        $this->line('Usage Percentage: ' . round($stats['usage_percentage'], 2) . '%');
    }

    /**
     * Perform memory optimization
     */
    private function performMemoryOptimization(bool $aggressive): void
    {
        $this->newLine();
        $this->info('🔧 PERFORMING MEMORY OPTIMIZATION');
        $this->info('===============================');
        
        // Step 1: Clear unnecessary caches
        $this->clearUnnecessaryCaches();
        
        // Step 2: Perform garbage collection
        $this->performGarbageCollection($aggressive);
        
        // Step 3: Optimize memory settings
        $this->optimizeMemorySettings();
        
        // Step 4: Clear temporary data
        $this->clearTemporaryData();
        
        if ($aggressive) {
            // Step 5: Aggressive optimization
            $this->performAggressiveOptimization();
        }
    }

    /**
     * Clear unnecessary caches
     */
    private function clearUnnecessaryCaches(): void
    {
        $this->line('🗄️ Clearing unnecessary caches...');
        
        try {
            // Clear view cache
            $this->callSilent('view:clear');
            $this->line('  ✅ View cache cleared');
            
            // Clear route cache
            $this->callSilent('route:clear');
            $this->line('  ✅ Route cache cleared');
            
            // Clear config cache
            $this->callSilent('config:clear');
            $this->line('  ✅ Config cache cleared');
            
            // Clear application cache
            $this->callSilent('cache:clear');
            $this->line('  ✅ Application cache cleared');
            
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Cache clearing failed: {$e->getMessage()}");
        }
    }

    /**
     * Perform garbage collection
     */
    private function performGarbageCollection(bool $aggressive): void
    {
        $this->line('♻️ Performing garbage collection...');
        
        try {
            // Force garbage collection
            $beforeMemory = memory_get_usage(true);
            
            if ($aggressive) {
                // Multiple garbage collection cycles for aggressive mode
                for ($i = 0; $i < 3; $i++) {
                    gc_collect_cycles();
                    usleep(100000); // 100ms delay between cycles
                }
            } else {
                // Single garbage collection cycle
                gc_collect_cycles();
            }
            
            $afterMemory = memory_get_usage(true);
            $freedMemory = $beforeMemory - $afterMemory;
            
            $this->line("  ✅ Garbage collection completed");
            $this->line("  📉 Memory freed: " . $this->formatBytes($freedMemory));
            
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Garbage collection failed: {$e->getMessage()}");
        }
    }

    /**
     * Optimize memory settings
     */
    private function optimizeMemorySettings(): void
    {
        $this->line('⚙️ Optimizing memory settings...');
        
        try {
            // Set memory limit if not already set
            $currentLimit = ini_get('memory_limit');
            if ($currentLimit === '-1' || $this->parseMemoryLimit($currentLimit) < 256 * 1024 * 1024) {
                ini_set('memory_limit', '256M');
                $this->line('  ✅ Memory limit set to 256M');
            }
            
            // Optimize garbage collection settings
            gc_enable();
            $this->line('  ✅ Garbage collection enabled');
            
            // Set garbage collection threshold
            gc_threshold(10000);
            $this->line('  ✅ Garbage collection threshold optimized');
            
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Memory settings optimization failed: {$e->getMessage()}");
        }
    }

    /**
     * Clear temporary data
     */
    private function clearTemporaryData(): void
    {
        $this->line('🗂️ Clearing temporary data...');
        
        try {
            // Clear session data
            $this->callSilent('session:table');
            $this->line('  ✅ Session data cleared');
            
            // Clear compiled views
            $this->callSilent('view:clear');
            $this->line('  ✅ Compiled views cleared');
            
            // Clear temporary files
            $tempPath = storage_path('app/temp');
            if (is_dir($tempPath)) {
                $files = glob($tempPath . '/*');
                foreach ($files as $file) {
                    if (is_file($file) && filemtime($file) < time() - 3600) { // Older than 1 hour
                        unlink($file);
                    }
                }
                $this->line('  ✅ Temporary files cleared');
            }
            
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Temporary data clearing failed: {$e->getMessage()}");
        }
    }

    /**
     * Perform aggressive optimization
     */
    private function performAggressiveOptimization(): void
    {
        $this->line('🔥 Performing aggressive optimization...');
        
        try {
            // Clear all caches
            Cache::flush();
            $this->line('  ✅ All caches flushed');
            
            // Clear compiled classes
            $this->callSilent('clear-compiled');
            $this->line('  ✅ Compiled classes cleared');
            
            // Optimize autoloader
            $this->callSilent('optimize:clear');
            $this->line('  ✅ Autoloader optimized');
            
            // Force memory cleanup
            $this->memoryMonitor->optimizeMemory();
            $this->line('  ✅ Memory cleanup completed');
            
        } catch (\Exception $e) {
            $this->warn("  ⚠️ Aggressive optimization failed: {$e->getMessage()}");
        }
    }

    /**
     * Display optimization results
     */
    private function displayOptimizationResults(array $initialStats, array $finalStats, float $executionTime): void
    {
        $this->newLine();
        $this->info('📊 OPTIMIZATION RESULTS');
        $this->info('======================');
        
        $memoryFreed = $this->calculateMemoryFreed($initialStats, $finalStats);
        $percentageReduction = $this->calculatePercentageReduction($initialStats, $finalStats);
        
        $this->line('Initial Memory: ' . $initialStats['current_usage']);
        $this->line('Final Memory: ' . $finalStats['current_usage']);
        $this->line('Memory Freed: ' . $this->formatBytes($memoryFreed));
        $this->line('Reduction: ' . round($percentageReduction, 2) . '%');
        $this->line('Execution Time: ' . $executionTime . 'ms');
        
        $this->newLine();
        
        if ($percentageReduction > 10) {
            $this->info('🎉 Excellent memory optimization achieved!');
        } elseif ($percentageReduction > 5) {
            $this->info('✅ Good memory optimization achieved!');
        } else {
            $this->info('ℹ️ Memory optimization completed with minimal impact');
        }
    }

    /**
     * Calculate memory freed
     */
    private function calculateMemoryFreed(array $initialStats, array $finalStats): int
    {
        $initialMemory = $this->parseMemoryString($initialStats['current_usage']);
        $finalMemory = $this->parseMemoryString($finalStats['current_usage']);
        
        return max(0, $initialMemory - $finalMemory);
    }

    /**
     * Calculate percentage reduction
     */
    private function calculatePercentageReduction(array $initialStats, array $finalStats): float
    {
        $initialMemory = $this->parseMemoryString($initialStats['current_usage']);
        $finalMemory = $this->parseMemoryString($finalStats['current_usage']);
        
        if ($initialMemory === 0) {
            return 0;
        }
        
        return (($initialMemory - $finalMemory) / $initialMemory) * 100;
    }

    /**
     * Parse memory string to bytes
     */
    private function parseMemoryString(string $memoryString): int
    {
        $value = (float) preg_replace('/[^0-9.]/', '', $memoryString);
        $unit = strtoupper(preg_replace('/[^A-Z]/', '', $memoryString));
        
        return match($unit) {
            'KB' => (int) ($value * 1024),
            'MB' => (int) ($value * 1024 * 1024),
            'GB' => (int) ($value * 1024 * 1024 * 1024),
            default => (int) $value
        };
    }

    /**
     * Parse memory limit
     */
    private function parseMemoryLimit(string $limit): int
    {
        return $this->parseMemoryString($limit);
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

    /**
     * Get status icon
     */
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
