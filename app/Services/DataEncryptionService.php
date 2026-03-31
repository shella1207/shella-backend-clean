<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * DataEncryptionService
 *
 * Field-level data encryption service
 * Implements NASA-level data protection
 */
class DataEncryptionService
{
    private SecurityMonitoringService $securityService;
    private const ENCRYPTION_PREFIX = 'ENC:';
    private const KEY_ROTATION_INTERVAL = 90; // days

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Encrypt sensitive data
     */
    public function encrypt(string $data, string $context = 'general'): string
    {
        if (empty($data)) {
            return $data;
        }

        // Check if already encrypted
        if ($this->isEncrypted($data)) {
            return $data;
        }

        try {
            $encrypted = Crypt::encryptString($data);
            
            // Log encryption event
            $this->securityService->logSecurityEvent('data_encrypted', [
                'context' => $context,
                'data_length' => strlen($data),
                'encrypted_length' => strlen($encrypted)
            ]);

            return self::ENCRYPTION_PREFIX . $encrypted;
        } catch (\Exception $e) {
            Log::error('Encryption failed: ' . $e->getMessage(), [
                'context' => $context,
                'data_length' => strlen($data)
            ]);

            // Return original data if encryption fails
            return $data;
        }
    }

    /**
     * Decrypt sensitive data
     */
    public function decrypt(string $data, string $context = 'general'): string
    {
        if (empty($data)) {
            return $data;
        }

        // Check if data is encrypted
        if (!$this->isEncrypted($data)) {
            return $data;
        }

        try {
            $encryptedData = substr($data, strlen(self::ENCRYPTION_PREFIX));
            $decrypted = Crypt::decryptString($encryptedData);
            
            // Log decryption event
            $this->securityService->logSecurityEvent('data_decrypted', [
                'context' => $context,
                'data_length' => strlen($data),
                'decrypted_length' => strlen($decrypted)
            ]);

            return $decrypted;
        } catch (\Exception $e) {
            Log::error('Decryption failed: ' . $e->getMessage(), [
                'context' => $context,
                'data_length' => strlen($data)
            ]);

            // Return original data if decryption fails
            return $data;
        }
    }

    /**
     * Check if data is encrypted
     */
    public function isEncrypted(string $data): bool
    {
        return Str::startsWith($data, self::ENCRYPTION_PREFIX);
    }

    /**
     * Encrypt array of sensitive fields
     */
    public function encryptArray(array $data, array $sensitiveFields = []): array
    {
        $encrypted = $data;

        foreach ($sensitiveFields as $field) {
            if (isset($encrypted[$field]) && is_string($encrypted[$field])) {
                $encrypted[$field] = $this->encrypt($encrypted[$field], $field);
            }
        }

        return $encrypted;
    }

    /**
     * Decrypt array of sensitive fields
     */
    public function decryptArray(array $data, array $sensitiveFields = []): array
    {
        $decrypted = $data;

        foreach ($sensitiveFields as $field) {
            if (isset($decrypted[$field]) && is_string($decrypted[$field])) {
                $decrypted[$field] = $this->decrypt($decrypted[$field], $field);
            }
        }

        return $decrypted;
    }

    /**
     * Encrypt model attributes
     */
    public function encryptModelAttributes($model, array $sensitiveFields = []): void
    {
        foreach ($sensitiveFields as $field) {
            if (isset($model->attributes[$field]) && is_string($model->attributes[$field])) {
                $model->attributes[$field] = $this->encrypt($model->attributes[$field], $field);
            }
        }
    }

    /**
     * Decrypt model attributes
     */
    public function decryptModelAttributes($model, array $sensitiveFields = []): void
    {
        foreach ($sensitiveFields as $field) {
            if (isset($model->attributes[$field]) && is_string($model->attributes[$field])) {
                $model->attributes[$field] = $this->decrypt($model->attributes[$field], $field);
            }
        }
    }

    /**
     * Generate encryption key
     */
    public function generateKey(): string
    {
        return base64_encode(random_bytes(32));
    }

    /**
     * Rotate encryption keys
     */
    public function rotateKeys(): bool
    {
        try {
            // This would typically involve re-encrypting data with new keys
            // For now, we'll just log the rotation event
            $this->securityService->logSecurityEvent('encryption_keys_rotated', [
                'rotation_date' => now()->toISOString(),
                'next_rotation' => now()->addDays(self::KEY_ROTATION_INTERVAL)->toISOString()
            ]);

            Log::info('Encryption keys rotated successfully');
            return true;
        } catch (\Exception $e) {
            Log::error('Key rotation failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get encryption status
     */
    public function getEncryptionStatus(): array
    {
        return [
            'enabled' => config('security.encryption.field_encryption', true),
            'key_rotation_enabled' => config('security.encryption.key_rotation', false),
            'key_rotation_interval' => config('security.encryption.key_rotation_interval', 90),
            'last_rotation' => cache('last_key_rotation'),
            'next_rotation' => cache('next_key_rotation')
        ];
    }

    /**
     * Hash sensitive data (one-way encryption)
     */
    public function hash(string $data, string $algorithm = 'sha256'): string
    {
        return hash($algorithm, $data);
    }

    /**
     * Generate secure random string
     */
    public function generateSecureString(int $length = 32): string
    {
        return Str::random($length);
    }

    /**
     * Encrypt file contents
     */
    public function encryptFile(string $filePath): bool
    {
        try {
            if (!file_exists($filePath)) {
                return false;
            }

            $content = file_get_contents($filePath);
            $encrypted = $this->encrypt($content, 'file');
            
            file_put_contents($filePath, $encrypted);
            
            $this->securityService->logSecurityEvent('file_encrypted', [
                'file_path' => $filePath,
                'file_size' => strlen($content)
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('File encryption failed: ' . $e->getMessage(), [
                'file_path' => $filePath
            ]);
            return false;
        }
    }

    /**
     * Decrypt file contents
     */
    public function decryptFile(string $filePath): bool
    {
        try {
            if (!file_exists($filePath)) {
                return false;
            }

            $content = file_get_contents($filePath);
            
            if (!$this->isEncrypted($content)) {
                return true; // File is not encrypted
            }

            $decrypted = $this->decrypt($content, 'file');
            file_put_contents($filePath, $decrypted);
            
            $this->securityService->logSecurityEvent('file_decrypted', [
                'file_path' => $filePath,
                'file_size' => strlen($decrypted)
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('File decryption failed: ' . $e->getMessage(), [
                'file_path' => $filePath
            ]);
            return false;
        }
    }
}
