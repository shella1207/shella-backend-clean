<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AuditSetCookieHeaders Command
 * 
 * Mandatory audit: Check if app-init and home-unified return Set-Cookie headers.
 * 
 * aziz: Cloudflare will bypass cache if Set-Cookie headers are present 🔥
 * This breaks edge caching, so we MUST ensure no cookies are set 💀
 * 
 * @author Aziz (24 years old) - the legend who prevents cache bypass 🔥
 */
class AuditSetCookieHeaders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'audit:set-cookie-headers 
                            {--base-url= : Base URL for testing (default: APP_URL from .env)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit app-init and home-unified endpoints for Set-Cookie headers';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $baseUrl = $this->option('base-url') ?: env('APP_URL', 'http://localhost');
        
        $this->info('🔍 Auditing endpoints for Set-Cookie headers...');
        $this->newLine();

        $endpoints = [
            [
                'name' => 'app-init',
                'url' => "{$baseUrl}/api/v1/app-init",
                'headers' => [
                    'zoneId' => '[2]',
                    'moduleId' => '6',
                    'Accept' => 'application/json',
                ],
            ],
            [
                'name' => 'home-unified',
                'url' => "{$baseUrl}/api/v2/home-unified?limit=10&offset=1&type=all",
                'headers' => [
                    'zoneId' => '[2]',
                    'moduleId' => '6',
                    'X-localization' => 'en',
                    'Accept' => 'application/json',
                ],
            ],
        ];

        $allPassed = true;

        foreach ($endpoints as $endpoint) {
            $this->info("Testing: {$endpoint['name']}");
            $this->line("URL: {$endpoint['url']}");

            try {
                $response = Http::withHeaders($endpoint['headers'])->get($endpoint['url']);
                
                $setCookieHeaders = $response->headers()['Set-Cookie'] ?? [];
                
                if (!empty($setCookieHeaders)) {
                    $this->error("❌ FAILED: Set-Cookie headers found!");
                    $this->table(['Header', 'Value'], collect($setCookieHeaders)->map(function ($value, $key) {
                        return [$key, $value];
                    })->toArray());
                    $allPassed = false;
                } else {
                    $this->info("✅ PASSED: No Set-Cookie headers");
                }

                // Also check for session cookies
                $allHeaders = $response->headers();
                $hasSessionCookie = false;
                foreach ($allHeaders as $headerName => $headerValue) {
                    if (stripos($headerName, 'set-cookie') !== false) {
                        if (is_array($headerValue)) {
                            foreach ($headerValue as $cookie) {
                                if (stripos($cookie, 'laravel_session') !== false || 
                                    stripos($cookie, 'XSRF-TOKEN') !== false) {
                                    $hasSessionCookie = true;
                                    break 2;
                                }
                            }
                        } else {
                            if (stripos($headerValue, 'laravel_session') !== false || 
                                stripos($headerValue, 'XSRF-TOKEN') !== false) {
                                $hasSessionCookie = true;
                                break;
                            }
                        }
                    }
                }

                if ($hasSessionCookie) {
                    $this->error("❌ FAILED: Session cookies detected!");
                    $allPassed = false;
                }

                $this->line("Status: {$response->status()}");
                $this->newLine();

            } catch (\Exception $e) {
                $this->error("❌ ERROR: {$e->getMessage()}");
                $allPassed = false;
                $this->newLine();
            }
        }

        $this->newLine();
        if ($allPassed) {
            $this->info('✅ AUDIT PASSED: No Set-Cookie headers found');
            $this->info('✅ Cloudflare edge caching will work correctly');
            return 0;
        } else {
            $this->error('❌ AUDIT FAILED: Set-Cookie headers detected');
            $this->error('❌ Cloudflare will bypass cache - FIX REQUIRED');
            return 1;
        }
    }
}








