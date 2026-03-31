<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * OptimizeConfig Command
 * 
 * Optimizes Laravel configuration for production performance
 * Caches configuration, routes, and views for faster loading
 */
class OptimizeConfig extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:optimize-config {--force : Force optimization even in development}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize Laravel configuration for production performance';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🚀 Starting Laravel configuration optimization...');
        
        // Check if we're in production or force flag is used
        if (!app()->environment('production') && !$this->option('force')) {
            $this->warn('⚠️  This command is designed for production environments.');
            if (!$this->confirm('Do you want to continue anyway?')) {
                $this->info('Optimization cancelled.');
                return 0;
            }
        }
        
        try {
            $this->optimizeConfiguration();
            $this->optimizeRoutes();
            $this->optimizeViews();
            $this->optimizeAutoloader();
            $this->optimizeCache();
            $this->optimizeSessions();
            
            $this->info('✅ Configuration optimization completed successfully!');
            
            // Log the optimization
            Log::info('Laravel configuration optimization completed', [
                'environment' => app()->environment(),
                'timestamp' => now()->toISOString()
            ]);
            
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Optimization failed: ' . $e->getMessage());
            Log::error('Configuration optimization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }
    
    /**
     * Optimize configuration caching
     */
    private function optimizeConfiguration(): void
    {
        $this->info('📋 Caching configuration...');
        
        Artisan::call('config:cache');
        
        if (file_exists(config_path('config.php'))) {
            $this->info('✅ Configuration cached successfully');
        } else {
            $this->warn('⚠️  Configuration cache file not found');
        }
    }
    
    /**
     * Optimize route caching
     */
    private function optimizeRoutes(): void
    {
        $this->info('🛣️  Caching routes...');
        
        // Check if routes can be cached
        if ($this->canCacheRoutes()) {
            Artisan::call('route:cache');
            $this->info('✅ Routes cached successfully');
        } else {
            $this->warn('⚠️  Routes cannot be cached (contains closures or dynamic routes)');
        }
    }
    
    /**
     * Optimize view caching
     */
    private function optimizeViews(): void
    {
        $this->info('👁️  Caching views...');
        
        Artisan::call('view:cache');
        
        $viewCachePath = storage_path('framework/views');
        if (is_dir($viewCachePath) && count(scandir($viewCachePath)) > 2) {
            $this->info('✅ Views cached successfully');
        } else {
            $this->warn('⚠️  View cache directory is empty');
        }
    }
    
    /**
     * Optimize autoloader
     */
    private function optimizeAutoloader(): void
    {
        $this->info('📦 Optimizing autoloader...');
        
        $command = 'composer dump-autoload --optimize --no-dev';
        $output = [];
        $returnCode = 0;
        
        // SECURITY FIX: Use Laravel's Process facade instead of exec()
        try {
            $process = \Illuminate\Support\Facades\Process::run($command);
            $returnCode = $process->exitCode();
            $output = $process->output();
        } catch (\Exception $e) {
            $returnCode = 1;
            $output = ['Error: ' . $e->getMessage()];
        }
        
        if ($returnCode === 0) {
            $this->info('✅ Autoloader optimized successfully');
        } else {
            $this->warn('⚠️  Autoloader optimization failed');
            $this->line('Command output: ' . implode("\n", $output));
        }
    }
    
    /**
     * Optimize cache configuration
     */
    private function optimizeCache(): void
    {
        $this->info('💾 Optimizing cache configuration...');
        
        // Clear existing cache
        Artisan::call('cache:clear');
        
        // Set cache driver to file if not already set
        if (config('cache.default') === 'file') {
            $this->info('✅ Cache configured for file-based storage');
        } else {
            $this->info('ℹ️  Cache driver: ' . config('cache.default'));
        }
    }
    
    /**
     * Optimize session configuration
     */
    private function optimizeSessions(): void
    {
        $this->info('🔐 Optimizing session configuration...');
        
        // Clear existing sessions
        Artisan::call('session:table');
        
        $sessionDriver = config('session.driver');
        $this->info("✅ Session driver: {$sessionDriver}");
        
        // Set session lifetime
        $lifetime = config('session.lifetime');
        $this->info("✅ Session lifetime: {$lifetime} minutes");
    }
    
    /**
     * Check if routes can be cached
     */
    private function canCacheRoutes(): bool
    {
        try {
            // Try to cache routes and see if it succeeds
            Artisan::call('route:cache');
            return true;
        } catch (\Exception $e) {
            // If caching fails, routes likely contain closures
            return false;
        }
    }
    
    /**
     * Get optimization summary
     */
    public function getOptimizationSummary(): array
    {
        $summary = [
            'environment' => app()->environment(),
            'timestamp' => now()->toISOString(),
            'config_cached' => file_exists(config_path('config.php')),
            'routes_cached' => file_exists(storage_path('framework/routes-v7.php')),
            'views_cached' => is_dir(storage_path('framework/views')) && count(scandir(storage_path('framework/views'))) > 2,
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'session_lifetime' => config('session.lifetime'),
        ];
        
        return $summary;
    }
    
    /**
     * Display optimization summary
     */
    public function displaySummary(): void
    {
        $summary = $this->getOptimizationSummary();
        
        $this->info('📊 Optimization Summary:');
        $this->table(
            ['Setting', 'Value'],
            [
                ['Environment', $summary['environment']],
                ['Config Cached', $summary['config_cached'] ? '✅ Yes' : '❌ No'],
                ['Routes Cached', $summary['routes_cached'] ? '✅ Yes' : '❌ No'],
                ['Views Cached', $summary['views_cached'] ? '✅ Yes' : '❌ No'],
                ['Cache Driver', $summary['cache_driver']],
                ['Session Driver', $summary['session_driver']],
                ['Session Lifetime', $summary['session_lifetime'] . ' minutes'],
            ]
        );
    }
    
    /**
     * Revert optimization
     */
    public function revertOptimization(): void
    {
        $this->info('🔄 Reverting optimization...');
        
        try {
            // Clear all caches
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            Artisan::call('cache:clear');
            
            $this->info('✅ Optimization reverted successfully');
        } catch (\Exception $e) {
            $this->error('❌ Failed to revert optimization: ' . $e->getMessage());
        }
    }
}
