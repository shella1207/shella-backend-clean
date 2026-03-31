<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\RedisOptimizationService;
use Illuminate\Support\Facades\Log;

/**
 * Redis Optimization Command
 * 
 * This command performs comprehensive Redis optimization tasks
 * including memory optimization, persistence tuning, and cleanup.
 * 
 * Usage:
 * php artisan redis:optimize
 * php artisan redis:optimize --memory
 * php artisan redis:optimize --persistence
 * php artisan redis:optimize --cleanup
 * php artisan redis:optimize --all
 */
class RedisOptimize extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'redis:optimize 
                            {--memory : Optimize memory settings}
                            {--persistence : Optimize persistence settings}
                            {--networking : Optimize networking settings}
                            {--cleanup : Clean up expired keys}
                            {--all : Run all optimizations}
                            {--use-case= : Optimize for specific use case (cache|session|queue|broadcast)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize Redis configuration and performance';

    /**
     * Redis optimization service instance
     *
     * @var RedisOptimizationService
     */
    private $redisOptimization;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(RedisOptimizationService $redisOptimization)
    {
        parent::__construct();
        $this->redisOptimization = $redisOptimization;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🚀 Starting Redis Optimization...');
        $this->newLine();

        try {
            $results = [];

            // Check if any specific optimization is requested
            if ($this->option('all') || (!$this->option('memory') && !$this->option('persistence') && 
                !$this->option('networking') && !$this->option('cleanup') && !$this->option('use-case'))) {
                
                $this->info('Running comprehensive optimization...');
                $results = $this->redisOptimization->runComprehensiveOptimization();
                
            } else {
                // Run specific optimizations
                if ($this->option('memory')) {
                    $this->info('Optimizing memory settings...');
                    $results['memory'] = $this->redisOptimization->optimizeMemory();
                }

                if ($this->option('persistence')) {
                    $this->info('Optimizing persistence settings...');
                    $results['persistence'] = $this->redisOptimization->optimizePersistence();
                }

                if ($this->option('networking')) {
                    $this->info('Optimizing networking settings...');
                    $results['networking'] = $this->redisOptimization->optimizeNetworking();
                }

                if ($this->option('cleanup')) {
                    $this->info('Cleaning up expired keys...');
                    $results['cleanup'] = $this->redisOptimization->cleanupExpiredKeys();
                }

                if ($useCase = $this->option('use-case')) {
                    $this->info("Optimizing for use case: $useCase");
                    $results['use_case'] = $this->redisOptimization->optimizeForUseCase($useCase);
                }
            }

            // Display results
            $this->displayResults($results);

            // Get and display recommendations
            $this->displayRecommendations();

            $this->newLine();
            $this->info('✅ Redis optimization completed successfully!');
            
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Redis optimization failed: ' . $e->getMessage());
            Log::error('Redis optimization command failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display optimization results
     *
     * @param array $results Optimization results
     * @return void
     */
    private function displayResults(array $results): void
    {
        $this->newLine();
        $this->info('📊 Optimization Results:');
        $this->newLine();

        foreach ($results as $key => $result) {
            if (is_array($result)) {
                if (isset($result['error'])) {
                    $this->error("$key: {$result['error']}");
                } else {
                    $this->line("$key: " . json_encode($result, JSON_PRETTY_PRINT));
                }
            } else {
                $this->line("$key: $result");
            }
        }
    }

    /**
     * Display optimization recommendations
     *
     * @return void
     */
    private function displayRecommendations(): void
    {
        $this->newLine();
        $this->info('💡 Optimization Recommendations:');
        
        $recommendations = $this->redisOptimization->getOptimizationRecommendations();
        
        if (empty($recommendations)) {
            $this->line('No specific recommendations at this time.');
        } else {
            foreach ($recommendations as $recommendation) {
                $this->warn("  - $recommendation");
            }
        }
    }
}
