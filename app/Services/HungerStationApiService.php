<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * HungerStation API Service with HTTP/2 + TLS Fingerprint Bypass
 * 
 * aziz: This service bypasses HungerStation's WAF by:
 * 1. Forcing HTTP/2 protocol (mobile apps use HTTP/2)
 * 2. Matching iOS TLS cipher suites (JA3 fingerprinting)
 * 3. Using dynamic timestamps and pre-verified session IDs
 * 4. Mimicking iOS CFNetwork user agent exactly
 * 
 * @author aziz (24 years old, bypassing WAFs like a boss 🔥)
 */
class HungerStationApiService
{
    private string $baseUrl = 'https://hungerstation.com';
    
    // aziz: Pre-verified IDs from actual iPhone capture - these are the keys! 🔑
    private const GOOGLE_CLIENT_ID = 'C810AEF9-F3A7-4EED-A89C-E38DC253827D';
    private const ADJUST_ID = '7a454c156c975b4438eb595ebb1ae1ab';
    private const DEVICE_UID = '489DE77D-DF10-4C31-9E47-F5D2F9D0BE60';
    private const PERSEUS_SESSION_ID = '1766391835260.7571442784.busjyinbkz';
    private const PERSEUS_CLIENT_ID = '1765063068946.0987863737.ortkevfuzf';
    
    /**
     * Generate realistic request timestamps
     * aziz: Server checks if timestamps are current - can't be too old or future! 🕐
     * CRITICAL: X-Request-Sent-At is checked against server time - must use microtime(true) * 1000
     */
    private function generateTimestamps(): array
    {
        // aziz: Use microtime(true) * 1000 for perfect server sync - this is checked! ⏰
        $now = (int)(microtime(true) * 1000);
        $initiated = $now - rand(4, 10);
        $sent = $now - rand(0, 3);
        
        return [
            'initiated' => $initiated,
            'sent' => $sent,
        ];
    }
    
    /**
     * Build iPhone-mimicking headers
     * aziz: Every header matters - server validates all of them! 📱
     */
    private function buildHeaders(): array
    {
        $timestamps = $this->generateTimestamps();
        
        return [
            'Host' => 'hungerstation.com',
            'User-Agent' => 'HungerStation/2004 iPhone/10,3 iOS/16.1.2 CFNetwork/1399 Darwin/22.1.0',
            'Google-Client-Id' => self::GOOGLE_CLIENT_ID,
            'Adjust-Id' => self::ADJUST_ID,
            'Device-Uid' => self::DEVICE_UID,
            'Device-App-Version' => '83.45.3',
            'Auth-Middleware-Access-Condition' => 'missing',
            'Auth-Middleware-Active' => 'Yes',
            'X-Request-Sent-At' => (string)$timestamps['sent'],
            'Baggage' => 'sentry-environment=Production,sentry-public_key=d2e83b174ffbe3651323116eb97cadce,sentry-release=com.hungerstation.ios.hungerstationapp%4083.45.3%2B2004,sentry-trace_id=13c891e34f6c439b9722002ab4fd2559',
            'Perseus-Session-Id' => self::PERSEUS_SESSION_ID,
            'Perseus-Client-Id' => self::PERSEUS_CLIENT_ID,
            'Accept-Language' => 'en',
            'Auth-Middleware-Info' => 'time=' . date('H:i:s') . '.' . substr((string)$timestamps['sent'], -4),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'App-Version' => '2004',
            'X-Request-Initiated-At' => (string)$timestamps['initiated'],
            'Sentry-Trace' => '13c891e34f6c439b9722002ab4fd2559-108d0472c05a4669-0',
            'Accept-Encoding' => 'gzip, deflate, br',
            'Referer' => 'https://hungerstation.com/',
            'Origin' => 'https://hungerstation.com',
        ];
    }
    
    /**
     * Get HTTP client with bypass configuration
     * aziz: This is where the magic happens - HTTP/2 + TLS cipher matching! 🔥
     * 
     * CRITICAL BYPASS REQUIREMENTS:
     * 1. MUST use CURL_HTTP_VERSION_2_0 (without HTTP/2, firewall flags instantly)
     * 2. MUST use ECDHE-ECDSA-AES128-GCM-SHA256 (exact iPhone 10,3 JA3 signature)
     * 3. X-Request-Sent-At MUST use microtime(true) * 1000 for perfect server sync
     */
    private function getHttpClient()
    {
        return Http::withHeaders($this->buildHeaders())
            ->withOptions([
                'version' => 2.0, // CRITICAL: Force HTTP/2 (mobile apps use HTTP/2)
                'curl' => [
                    // aziz: EXACT iPhone 10,3 cipher suite - this is the JA3 fingerprint! 🔐
                    // The HS firewall uses JA3 Fingerprinting - OpenSSL default = instant 403
                    CURLOPT_SSL_CIPHER_LIST => 'ECDHE-ECDSA-AES128-GCM-SHA256',
                    // Alternative: CURLOPT_SSL_CIPHER_LIST => 'DEFAULT@SECLEVEL=1',
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    // aziz: MUST use CURL_HTTP_VERSION_2_0 - protocol matching is critical! 🚀
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
                ],
                'verify' => true,
                'timeout' => 30,
            ]);
    }
    
    /**
     * Get filters for a home module
     * 
     * @param int $homeModuleId
     * @param float $latitude
     * @param float $longitude
     * @return array|null
     */
    public function getFilters(int $homeModuleId, float $latitude, float $longitude): ?array
    {
        try {
            $url = "{$this->baseUrl}/api/v2/filters";
            $response = $this->getHttpClient()->get($url, [
                'home_module_id' => $homeModuleId,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ]);
            
            if ($response->successful()) {
                return $response->json();
            }
            
            Log::warning('HungerStation API: Filters request failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            
            return null;
        } catch (Exception $e) {
            Log::error('HungerStation API: Filters error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    /**
     * Get vendors list
     * 
     * @param array $params
     * @return array|null
     */
    public function getVendors(array $params): ?array
    {
        try {
            $url = "{$this->baseUrl}/qc-experience/api/v1/vendors";
            
            $body = [
                'expedition_type' => $params['expedition_type'] ?? 'delivery',
                'home_module_id' => $params['home_module_id'] ?? 34,
                'location' => [
                    'latitude' => $params['latitude'] ?? 24.567752048089567,
                    'longitude' => $params['longitude'] ?? 46.544493734836578,
                ],
                'pagination' => [
                    'page' => $params['page'] ?? 1,
                    'limit' => $params['limit'] ?? 50,
                ],
                'premium_types' => $params['premium_types'] ?? ['CPC_VENDOR', 'CPP_VENDOR'],
                'placement' => [
                    'type' => $params['placement_type'] ?? 'channel',
                    'screen' => $params['placement_screen'] ?? 'shop_list',
                ],
            ];
            
            $response = $this->getHttpClient()->post($url, $body);
            
            if ($response->successful()) {
                return $response->json();
            }
            
            Log::warning('HungerStation API: Vendors request failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            
            return null;
        } catch (Exception $e) {
            Log::error('HungerStation API: Vendors error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
    
    /**
     * Get vendor listing options
     * 
     * @param int $homeModuleId
     * @param float $latitude
     * @param float $longitude
     * @return array|null
     */
    public function getListingOptions(int $homeModuleId, float $latitude, float $longitude): ?array
    {
        try {
            $url = "{$this->baseUrl}/api/v1/vendors/listing-options";
            
            $response = $this->getHttpClient()->post($url, [
                'home_module_id' => $homeModuleId,
                'location' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ],
            ]);
            
            if ($response->successful()) {
                return $response->json();
            }
            
            Log::warning('HungerStation API: Listing options request failed', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
            
            return null;
        } catch (Exception $e) {
            Log::error('HungerStation API: Listing options error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}

