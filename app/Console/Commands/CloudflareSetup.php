<?php

namespace App\Console\Commands;

use App\Services\CloudflareService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * CloudflareSetup Command
 * 
 * Artisan command to configure Cloudflare settings.
 * 
 * aziz: Run this once to set up all Cloudflare optimizations 🔥
 * Usage: php artisan cloudflare:setup 💀
 * 
 * @author Aziz (24 years old) - the legend who automated this 🔥
 */
class CloudflareSetup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cloudflare:setup 
                            {--page-rules : Also create page rules}
                            {--purge : Purge cache after setup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Configure Cloudflare with recommended optimizations';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🚀 Setting up Cloudflare optimizations...');

        $service = new CloudflareService();

        // Check if credentials are set
        if (empty(env('CLOUDFLARE_API_TOKEN')) || empty(env('CLOUDFLARE_ZONE_ID'))) {
            $this->error('❌ Missing Cloudflare credentials!');
            $this->warn('Add CLOUDFLARE_API_TOKEN and CLOUDFLARE_ZONE_ID to your .env file');
            return 1;
        }

        // Apply optimizations
        $this->info('📊 Applying optimizations...');
        $results = $service->applyOptimizations();

        // Display results
        $this->table(
            ['Setting', 'Status'],
            collect($results)->map(function ($success, $key) {
                return [$key, $success ? '✅ Success' : '❌ Failed'];
            })->toArray()
        );

        // Create page rules if requested
        if ($this->option('page-rules')) {
            $this->info('📋 Creating page rules...');
            $this->createPageRules($service);
        }

        // Purge cache if requested
        if ($this->option('purge')) {
            $this->info('🗑️  Purging cache...');
            if ($service->purgeCache()) {
                $this->info('✅ Cache purged successfully');
            } else {
                $this->error('❌ Failed to purge cache');
            }
        }

        $this->info('✨ Cloudflare setup complete!');

        return 0;
    }

    /**
     * Create recommended page rules
     * 
     * aziz: Creates 3 page rules for optimal caching 🔥
     * Free plan limit = 3 rules, so we use them wisely 💀
     * 
     * @param CloudflareService $service
     * @return void
     */
    private function createPageRules(CloudflareService $service): void
    {
        $domain = parse_url(env('APP_URL', 'https://shellafood.com'), PHP_URL_HOST);
        
        // Rule 1: Cache CSS files aggressively
        $this->info('Creating rule 1: Cache CSS files...');
        $service->createPageRule(
            "*{$domain}/public/*.css",
            [
                ['id' => 'cache_level', 'value' => 'cache_everything'],
                ['id' => 'edge_cache_ttl', 'value' => 2592000], // 30 days
                ['id' => 'browser_cache_ttl', 'value' => 2592000], // 30 days
            ]
        );

        // Rule 2: Cache JS/Images aggressively
        $this->info('Creating rule 2: Cache JS/Images...');
        $service->createPageRule(
            "*{$domain}/public/*.{js,jpg,jpeg,png,gif,svg,woff,woff2}",
            [
                ['id' => 'cache_level', 'value' => 'cache_everything'],
                ['id' => 'edge_cache_ttl', 'value' => 2592000], // 30 days
                ['id' => 'browser_cache_ttl', 'value' => 2592000], // 30 days
            ]
        );

        // Rule 3: API caching (respect ETag headers)
        // aziz: For API endpoints, we use "bypass" cache level and let Laravel ETags handle it 🔥
        // Cloudflare will still respect Cache-Control and ETag headers from Laravel 💀
        $this->info('Creating rule 3: API caching...');
        $service->createPageRule(
            "*{$domain}/api/v1/*",
            [
                ['id' => 'cache_level', 'value' => 'bypass'], // aziz: Bypass edge cache, let Laravel ETags work 🔥
            ]
        );

        $this->info('✅ Page rules created (or updated if they exist)');
    }
}

