<?php

namespace App\Console\Commands;

use App\Services\CloudflareService;
use Illuminate\Console\Command;

/**
 * CloudflareStatus Command
 * 
 * Check Cloudflare configuration and analytics.
 * 
 * aziz: See what's configured and how it's performing 🔥
 * Usage: php artisan cloudflare:status 💀
 * 
 * @author Aziz (24 years old) - the legend who made this 🔥
 */
class CloudflareStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cloudflare:status 
                            {--analytics : Show analytics data}
                            {--page-rules : Show page rules}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Cloudflare configuration and status';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $service = new CloudflareService();

        // Check if credentials are set
        if (empty(env('CLOUDFLARE_API_TOKEN')) || empty(env('CLOUDFLARE_ZONE_ID'))) {
            $this->error('❌ Missing Cloudflare credentials!');
            return 1;
        }

        $this->info('📊 Cloudflare Configuration Status');
        $this->newLine();

        // Get zone settings
        $settings = $service->getZoneSettings();
        if ($settings) {
            $this->info('⚙️  Zone Settings:');
            $this->displaySettings($settings);
        } else {
            $this->error('❌ Could not fetch zone settings');
        }

        // Show page rules if requested
        if ($this->option('page-rules')) {
            $this->newLine();
            $this->info('📋 Page Rules:');
            $this->displayPageRules($service);
        }

        // Show analytics if requested
        if ($this->option('analytics')) {
            $this->newLine();
            $this->info('📈 Analytics (Last 7 Days):');
            $this->displayAnalytics($service);
        }

        return 0;
    }

    /**
     * Display zone settings
     * 
     * @param array $settings
     * @return void
     */
    private function displaySettings(array $settings): void
    {
        $importantSettings = [
            'minify' => 'Auto Minify',
            'brotli' => 'Brotli Compression',
            'cache_level' => 'Cache Level',
            'browser_cache_ttl' => 'Browser Cache TTL',
            'always_online' => 'Always Online',
            'ssl' => 'SSL Mode',
            'always_use_https' => 'Always Use HTTPS',
            'min_tls_version' => 'Min TLS Version',
            'security_level' => 'Security Level',
            'http3' => 'HTTP/3 (QUIC)',
            '0rtt' => '0-RTT',
        ];

        $rows = [];
        foreach ($importantSettings as $key => $label) {
            $value = $settings[$key]['value'] ?? 'N/A';
            $status = $this->formatSettingValue($value);
            $rows[] = [$label, $status];
        }

        $this->table(['Setting', 'Value'], $rows);
    }

    /**
     * Format setting value for display
     * 
     * @param mixed $value
     * @return string
     */
    private function formatSettingValue($value): string
    {
        if (is_bool($value)) {
            return $value ? '✅ Enabled' : '❌ Disabled';
        }

        if (is_array($value)) {
            $enabled = [];
            foreach ($value as $k => $v) {
                if ($v) {
                    $enabled[] = $k;
                }
            }
            return !empty($enabled) ? '✅ ' . implode(', ', $enabled) : '❌ Disabled';
        }

        if (is_numeric($value)) {
            $hours = round($value / 3600, 1);
            return "{$value}s ({$hours}h)";
        }

        return (string) $value;
    }

    /**
     * Display page rules
     * 
     * @param CloudflareService $service
     * @return void
     */
    private function displayPageRules(CloudflareService $service): void
    {
        $rules = $service->getPageRules();
        
        if (empty($rules)) {
            $this->warn('No page rules found');
            return;
        }

        $rows = [];
        foreach ($rules as $rule) {
            $target = $rule['targets'][0]['constraint']['value'] ?? 'N/A';
            $status = $rule['status'] === 'active' ? '✅ Active' : '❌ Inactive';
            $rows[] = [$target, $status];
        }

        $this->table(['URL Pattern', 'Status'], $rows);
    }

    /**
     * Display analytics
     * 
     * @param CloudflareService $service
     * @return void
     */
    private function displayAnalytics(CloudflareService $service): void
    {
        $analytics = $service->getAnalytics('-7d', 'now');
        
        if (!$analytics) {
            $this->warn('Could not fetch analytics');
            return;
        }

        $totals = $analytics['totals'] ?? [];
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Requests', number_format($totals['requests']['all'] ?? 0)],
                ['Bandwidth', $this->formatBytes($totals['bandwidth']['all'] ?? 0)],
                ['Cache Hit Rate', $this->formatCacheHitRate($totals)],
                ['Threats Blocked', number_format($totals['threats']['all'] ?? 0)],
            ]
        );
    }

    /**
     * Format bytes to human readable
     * 
     * @param int $bytes
     * @return string
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }

    /**
     * Format cache hit rate
     * 
     * @param array $totals
     * @return string
     */
    private function formatCacheHitRate(array $totals): string
    {
        $cached = $totals['requests']['cached'] ?? 0;
        $all = $totals['requests']['all'] ?? 1;
        
        if ($all === 0) {
            return 'N/A';
        }
        
        $rate = ($cached / $all) * 100;
        return round($rate, 2) . '%';
    }
}

