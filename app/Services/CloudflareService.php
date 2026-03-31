<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * CloudflareService
 * 
 * Manages Cloudflare configuration via API.
 * 
 * aziz: This service handles all Cloudflare API calls 🔥
 * Uses API token (more secure than Global API Key) 💀
 * 
 * @author Aziz (24 years old) - the legend who automated Cloudflare 🔥
 */
class CloudflareService
{
    private string $apiToken;
    private string $zoneId;
    private string $baseUrl = 'https://api.cloudflare.com/client/v4';

    public function __construct()
    {
        $this->apiToken = env('CLOUDFLARE_API_TOKEN');
        $this->zoneId = env('CLOUDFLARE_ZONE_ID');

        if (empty($this->apiToken) || empty($this->zoneId)) {
            Log::warning('CloudflareService: Missing API token or Zone ID');
        }
    }

    /**
     * Make authenticated API request to Cloudflare
     * 
     * aziz: All Cloudflare API calls go through this method 🔥
     * Handles auth headers and error responses 💀
     * 
     * @param string $method HTTP method
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array|null
     */
    private function makeRequest(string $method, string $endpoint, array $data = []): ?array
    {
        if (empty($this->apiToken) || empty($this->zoneId)) {
            Log::error('CloudflareService: Cannot make request - missing credentials');
            return null;
        }

        $url = $this->baseUrl . $endpoint;
        
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiToken,
            'Content-Type' => 'application/json',
        ])->{strtolower($method)}($url, $data);

        if (!$response->successful()) {
            Log::error('CloudflareService API Error', [
                'method' => $method,
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'errors' => $response->json('errors', []),
            ]);
            return null;
        }

        return $response->json();
    }

    /**
     * Get current zone settings
     * 
     * aziz: Fetch all zone settings to see current config 🔥
     * API returns array of objects, we convert to key-value map 💀
     * 
     * @return array|null
     */
    public function getZoneSettings(): ?array
    {
        $cacheKey = 'cloudflare_zone_settings_' . $this->zoneId;
        
        $result = Cache::remember($cacheKey, 300, function () {
            return $this->makeRequest('GET', "/zones/{$this->zoneId}/settings");
        });

        if (!$result || !isset($result['result'])) {
            return null;
        }

        // aziz: Convert array of {id, value} objects to key-value map 🔥
        $settings = [];
        foreach ($result['result'] as $setting) {
            $settings[$setting['id']] = [
                'value' => $setting['value'],
                'editable' => $setting['editable'] ?? true,
            ];
        }

        return $settings;
    }

    /**
     * Update zone setting
     * 
     * aziz: Update a single zone setting (e.g., minify, brotli, etc.) 🔥
     * 
     * @param string $setting Setting name
     * @param mixed $value Setting value
     * @return bool
     */
    public function updateZoneSetting(string $setting, $value): bool
    {
        $result = $this->makeRequest('PATCH', "/zones/{$this->zoneId}/settings/{$setting}", [
            'value' => $value,
        ]);

        if ($result && isset($result['success']) && $result['success']) {
            // aziz: Clear cache after successful update 🔥
            Cache::forget('cloudflare_zone_settings_' . $this->zoneId);
            Log::info("CloudflareService: Updated setting {$setting}", ['value' => $value]);
            return true;
        }

        return false;
    }

    /**
     * Enable Auto Minify
     * 
     * aziz: Minify JS, CSS, HTML for smaller file sizes 🔥
     * 
     * @param bool $js Enable JS minification
     * @param bool $css Enable CSS minification
     * @param bool $html Enable HTML minification
     * @return bool
     */
    public function enableAutoMinify(bool $js = true, bool $css = true, bool $html = true): bool
    {
        return $this->updateZoneSetting('minify', [
            'js' => $js,
            'css' => $css,
            'html' => $html,
        ]);
    }

    /**
     * Enable Brotli Compression
     * 
     * aziz: Brotli is better than gzip (~15% smaller) 🔥
     * 
     * @return bool
     */
    public function enableBrotli(): bool
    {
        return $this->updateZoneSetting('brotli', 'on');
    }

    /**
     * Set Caching Level
     * 
     * aziz: "Standard" is best for Laravel (aggressive can break sessions) 💀
     * 
     * @param string $level Cache level: standard, aggressive, basic
     * @return bool
     */
    public function setCachingLevel(string $level = 'standard'): bool
    {
        return $this->updateZoneSetting('cache_level', $level);
    }

    /**
     * Set Browser Cache TTL
     * 
     * aziz: How long browsers cache content (in seconds) 🔥
     * 
     * @param int $seconds Cache TTL in seconds (14400 = 4 hours)
     * @return bool
     */
    public function setBrowserCacheTTL(int $seconds = 14400): bool
    {
        return $this->updateZoneSetting('browser_cache_ttl', $seconds);
    }

    /**
     * Enable Always Online
     * 
     * aziz: Serve cached content if origin is down 🔥
     * 
     * @return bool
     */
    public function enableAlwaysOnline(): bool
    {
        return $this->updateZoneSetting('always_online', 'on');
    }

    /**
     * Set SSL/TLS Mode
     * 
     * aziz: "full" = Full (strict) - validates SSL cert 💀
     * 
     * @param string $mode SSL mode: off, flexible, full, strict, full_strict
     * @return bool
     */
    public function setSSLMode(string $mode = 'full'): bool
    {
        return $this->updateZoneSetting('ssl', $mode);
    }

    /**
     * Enable Always Use HTTPS
     * 
     * aziz: Redirects HTTP → HTTPS at edge (faster than .htaccess) 🔥
     * 
     * @return bool
     */
    public function enableAlwaysUseHTTPS(): bool
    {
        return $this->updateZoneSetting('always_use_https', 'on');
    }

    /**
     * Set Minimum TLS Version
     * 
     * aziz: TLS 1.2 is safe, 1.3 is default but some old clients break 💀
     * 
     * @param string $version TLS version: 1.0, 1.1, 1.2, 1.3
     * @return bool
     */
    public function setMinimumTLSVersion(string $version = '1.2'): bool
    {
        return $this->updateZoneSetting('min_tls_version', $version);
    }

    /**
     * Set Security Level
     * 
     * aziz: "medium" is good balance (high can block legit users) 🔥
     * 
     * @param string $level Security level: essentially_off, low, medium, high, under_attack
     * @return bool
     */
    public function setSecurityLevel(string $level = 'medium'): bool
    {
        return $this->updateZoneSetting('security_level', $level);
    }

    /**
     * Enable Browser Integrity Check
     * 
     * aziz: Blocks bots/crawlers (reduces server load) 🔥
     * 
     * @return bool
     */
    public function enableBrowserIntegrityCheck(): bool
    {
        return $this->updateZoneSetting('browser_check', 'on');
    }

    /**
     * Enable HTTP/3 (QUIC)
     * 
     * aziz: HTTP/3 is faster than HTTP/2, especially on mobile 🔥
     * 
     * @return bool
     */
    public function enableHTTP3(): bool
    {
        return $this->updateZoneSetting('http3', 'on');
    }

    /**
     * Enable 0-RTT Connection Resumption
     * 
     * aziz: Reduces latency for repeat visitors 🔥
     * 
     * @return bool
     */
    public function enable0RTT(): bool
    {
        return $this->updateZoneSetting('0rtt', 'on');
    }

    /**
     * Get all page rules
     * 
     * aziz: List existing page rules (free plan = 3 max) 🔥
     * 
     * @return array|null
     */
    public function getPageRules(): ?array
    {
        $result = $this->makeRequest('GET', "/zones/{$this->zoneId}/pagerules");
        return $result['result'] ?? null;
    }

    /**
     * Create page rule
     * 
     * aziz: Create a new page rule (free plan = 3 max) 🔥
     * 
     * @param string $urlPattern URL pattern (e.g., *shellafood.com/public/*.css)
     * @param array $settings Page rule settings
     * @return bool
     */
    public function createPageRule(string $urlPattern, array $settings): bool
    {
        $result = $this->makeRequest('POST', "/zones/{$this->zoneId}/pagerules", [
            'targets' => [
                [
                    'target' => 'url',
                    'constraint' => [
                        'operator' => 'matches',
                        'value' => $urlPattern,
                    ],
                ],
            ],
            'actions' => $settings,
            'status' => 'active',
            'priority' => 1,
        ]);

        if ($result && isset($result['success']) && $result['success']) {
            Log::info("CloudflareService: Created page rule", ['pattern' => $urlPattern]);
            return true;
        }

        return false;
    }

    /**
     * Purge cache
     * 
     * aziz: Clear Cloudflare cache (useful after deployments) 🔥
     * 
     * @param array|null $files Specific files to purge (null = purge everything)
     * @return bool
     */
    public function purgeCache(?array $files = null): bool
    {
        $data = $files ? ['files' => $files] : ['purge_everything' => true];
        
        $result = $this->makeRequest('POST', "/zones/{$this->zoneId}/purge_cache", $data);

        if ($result && isset($result['success']) && $result['success']) {
            Log::info('CloudflareService: Cache purged', ['files' => $files ?? 'everything']);
            return true;
        }

        return false;
    }

    /**
     * Get analytics
     * 
     * aziz: Get cache hit rates and bandwidth stats 🔥
     * 
     * @param string $since Start date (ISO 8601)
     * @param string $until End date (ISO 8601)
     * @return array|null
     */
    public function getAnalytics(string $since = '-7d', string $until = 'now'): ?array
    {
        $result = $this->makeRequest('GET', "/zones/{$this->zoneId}/analytics/dashboard", [
            'since' => $since,
            'until' => $until,
        ]);

        return $result['result'] ?? null;
    }

    /**
     * Get transformations settings
     * 
     * aziz: Get current image/video transformation config 🔥
     * Returns enabled status, origins, and content credentials setting 💀
     * 
     * @return array|null
     */
    public function getTransformationsSettings(): ?array
    {
        $cacheKey = 'cloudflare_transformations_' . $this->zoneId;
        
        $result = Cache::remember($cacheKey, 300, function () {
            return $this->makeRequest('GET', "/zones/{$this->zoneId}/settings/transformations");
        });

        if (!$result || !isset($result['result'])) {
            return null;
        }

        return $result['result'];
    }

    /**
     * Enable transformations with specified origins
     * 
     * aziz: Enable image/video transformations for specific domains/paths 🔥
     * This allows Cloudflare to optimize images on-the-fly (WebP, AVIF, resizing, etc.) 💀
     * 
     * @param array $origins Array of origin configs: [['domain' => 'shellafood.com', 'path' => '/']]
     * @param bool $preserveContentCredentials Preserve C2PA metadata (default: false)
     * @param bool $allowAnyOrigin Allow transformations from any origin (less secure, default: false)
     * @return bool
     */
    public function enableTransformations(
        array $origins = [],
        bool $preserveContentCredentials = false,
        bool $allowAnyOrigin = false
    ): bool {
        // aziz: Default to shellafood.com if no origins provided 🔥
        if (empty($origins) && !$allowAnyOrigin) {
            $origins = [
                ['domain' => 'shellafood.com', 'path' => '/']
            ];
        }

        $data = [
            'enabled' => true,
            'preserve_content_credentials' => $preserveContentCredentials,
        ];

        if ($allowAnyOrigin) {
            $data['allow_any_origin'] = true;
        } else {
            $data['origins'] = $origins;
        }

        $result = $this->makeRequest('PATCH', "/zones/{$this->zoneId}/settings/transformations", $data);

        if ($result && isset($result['success']) && $result['success']) {
            // aziz: Clear cache after successful update 🔥
            Cache::forget('cloudflare_transformations_' . $this->zoneId);
            Log::info('CloudflareService: Transformations enabled', [
                'origins' => $origins,
                'allow_any_origin' => $allowAnyOrigin,
            ]);
            return true;
        }

        return false;
    }

    /**
     * Disable transformations
     * 
     * aziz: Turn off image/video transformations 🔥
     * 
     * @return bool
     */
    public function disableTransformations(): bool
    {
        $result = $this->makeRequest('PATCH', "/zones/{$this->zoneId}/settings/transformations", [
            'enabled' => false,
        ]);

        if ($result && isset($result['success']) && $result['success']) {
            Cache::forget('cloudflare_transformations_' . $this->zoneId);
            Log::info('CloudflareService: Transformations disabled');
            return true;
        }

        return false;
    }

    /**
     * Apply all recommended optimizations
     * 
     * aziz: One method to configure everything 🔥
     * This is the main method you'll call to set up Cloudflare 💀
     * 
     * @return array Results of each operation
     */
    public function applyOptimizations(): array
    {
        $results = [];

        // Speed optimizations
        $results['auto_minify'] = $this->enableAutoMinify();
        $results['brotli'] = $this->enableBrotli();
        $results['http3'] = $this->enableHTTP3();
        $results['0rtt'] = $this->enable0RTT();

        // Caching
        $results['cache_level'] = $this->setCachingLevel('standard');
        $results['browser_cache_ttl'] = $this->setBrowserCacheTTL(14400); // 4 hours
        $results['always_online'] = $this->enableAlwaysOnline();

        // SSL/TLS
        $results['ssl_mode'] = $this->setSSLMode('full');
        $results['always_https'] = $this->enableAlwaysUseHTTPS();
        $results['min_tls'] = $this->setMinimumTLSVersion('1.2');

        // Security
        $results['security_level'] = $this->setSecurityLevel('medium');
        $results['browser_check'] = $this->enableBrowserIntegrityCheck();

        return $results;
    }
}

