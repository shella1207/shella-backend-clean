<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

/**
 * MultiFactorAuthService
 *
 * Two-Factor Authentication (2FA) service
 * Implements NASA-level MFA capabilities
 */
class MultiFactorAuthService
{
    private const MFA_CACHE_PREFIX = 'mfa_';
    private const MFA_EXPIRY_MINUTES = 10;
    private const MAX_ATTEMPTS = 3;

    /**
     * Generate MFA code for user
     */
    public function generateMFACode(int $userId): string
    {
        // Generate a 6-digit numeric code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        $cacheKey = self::MFA_CACHE_PREFIX . $userId;
        
        // Store code with expiry
        Cache::put($cacheKey, [
            'code' => $code,
            'attempts' => 0,
            'created_at' => now(),
            'expires_at' => now()->addMinutes(self::MFA_EXPIRY_MINUTES)
        ], now()->addMinutes(self::MFA_EXPIRY_MINUTES + 5));

        Log::info('MFA code generated', [
            'user_id' => $userId,
            'expires_at' => now()->addMinutes(self::MFA_EXPIRY_MINUTES)
        ]);

        return $code;
    }

    /**
     * Verify MFA code
     */
    public function verifyMFACode(int $userId, string $code): bool
    {
        $cacheKey = self::MFA_CACHE_PREFIX . $userId;
        $mfaData = Cache::get($cacheKey);

        if (!$mfaData) {
            Log::warning('MFA verification failed - no code found', [
                'user_id' => $userId
            ]);
            return false;
        }

        // Check if code has expired
        if (now()->isAfter($mfaData['expires_at'])) {
            Cache::forget($cacheKey);
            Log::warning('MFA verification failed - code expired', [
                'user_id' => $userId,
                'expired_at' => $mfaData['expires_at']
            ]);
            return false;
        }

        // Check if max attempts exceeded
        if ($mfaData['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($cacheKey);
            Log::warning('MFA verification failed - max attempts exceeded', [
                'user_id' => $userId,
                'attempts' => $mfaData['attempts']
            ]);
            return false;
        }

        // Increment attempts
        $mfaData['attempts']++;
        Cache::put($cacheKey, $mfaData, now()->addMinutes(self::MFA_EXPIRY_MINUTES + 5));

        // Verify code
        if ($mfaData['code'] === $code) {
            // Clear the MFA data on successful verification
            Cache::forget($cacheKey);
            
            Log::info('MFA verification successful', [
                'user_id' => $userId
            ]);
            
            return true;
        }

        Log::warning('MFA verification failed - invalid code', [
            'user_id' => $userId,
            'attempts' => $mfaData['attempts']
        ]);

        return false;
    }

    /**
     * Check if MFA is required for user
     */
    public function isMFARequired(int $userId): bool
    {
        // For now, return false to maintain existing functionality
        // This can be enhanced to check user preferences or admin settings
        return false;
    }

    /**
     * Get remaining attempts for user
     */
    public function getRemainingAttempts(int $userId): int
    {
        $cacheKey = self::MFA_CACHE_PREFIX . $userId;
        $mfaData = Cache::get($cacheKey);

        if (!$mfaData) {
            return 0;
        }

        return max(0, self::MAX_ATTEMPTS - $mfaData['attempts']);
    }

    /**
     * Get code expiry time for user
     */
    public function getCodeExpiry(int $userId): ?Carbon
    {
        $cacheKey = self::MFA_CACHE_PREFIX . $userId;
        $mfaData = Cache::get($cacheKey);

        return $mfaData['expires_at'] ?? null;
    }

    /**
     * Clear MFA data for user
     */
    public function clearMFAData(int $userId): void
    {
        $cacheKey = self::MFA_CACHE_PREFIX . $userId;
        Cache::forget($cacheKey);
    }

    /**
     * Check if MFA session is valid
     */
    public function isMFASessionValid(int $userId): bool
    {
        $cacheKey = self::MFA_CACHE_PREFIX . $userId;
        $mfaData = Cache::get($cacheKey);

        if (!$mfaData) {
            return false;
        }

        return !now()->isAfter($mfaData['expires_at']);
    }
}
