<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * FileUploadSecurityService
 *
 * Enhanced file upload security service
 * Implements NASA-level file protection
 */
class FileUploadSecurityService
{
    private SecurityMonitoringService $securityService;
    private DataEncryptionService $encryptionService;

    public function __construct(
        SecurityMonitoringService $securityService,
        DataEncryptionService $encryptionService
    ) {
        $this->securityService = $securityService;
        $this->encryptionService = $encryptionService;
    }

    /**
     * Validate and process file upload
     */
    public function processFileUpload(UploadedFile $file, string $destination = 'uploads'): array
    {
        $fileName = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        $mimeType = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        // Log upload attempt
        $this->securityService->logSecurityEvent('file_upload_attempt', [
            'file_name' => $fileName,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'destination' => $destination
        ]);

        // Validate file
        $validationResult = $this->validateFile($file);
        if (!$validationResult['valid']) {
            return $validationResult;
        }

        // Scan for malware
        $scanResult = $this->scanForMalware($file);
        if (!$scanResult['clean']) {
            return $scanResult;
        }

        // Generate secure filename
        $secureFileName = $this->generateSecureFileName($fileName, $extension);

        // Store file securely
        $storageResult = $this->storeFileSecurely($file, $destination, $secureFileName);
        if (!$storageResult['success']) {
            return $storageResult;
        }

        // Log successful upload
        $this->securityService->logSecurityEvent('file_upload_successful', [
            'original_name' => $fileName,
            'secure_name' => $secureFileName,
            'file_size' => $fileSize,
            'destination' => $destination,
            'file_path' => $storageResult['path']
        ]);

        return [
            'success' => true,
            'original_name' => $fileName,
            'secure_name' => $secureFileName,
            'file_path' => $storageResult['path'],
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'hash' => $storageResult['hash']
        ];
    }

    /**
     * Validate file upload
     */
    private function validateFile(UploadedFile $file): array
    {
        $fileName = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        $mimeType = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        // Check file size
        $maxSize = config('security.file_upload.max_size', 10485760); // 10MB
        if ($fileSize > $maxSize) {
            $this->securityService->logSecurityEvent('file_upload_size_violation', [
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'max_size' => $maxSize
            ]);

            return [
                'valid' => false,
                'error' => 'File size exceeds maximum allowed size',
                'file_size' => $fileSize,
                'max_size' => $maxSize
            ];
        }

        // Check MIME type
        $allowedMimeTypes = config('security.file_upload.allowed_mime_types', []);
        if (!empty($allowedMimeTypes) && !in_array($mimeType, $allowedMimeTypes)) {
            $this->securityService->logSecurityEvent('file_upload_type_violation', [
                'file_name' => $fileName,
                'mime_type' => $mimeType,
                'allowed_types' => $allowedMimeTypes
            ]);

            return [
                'valid' => false,
                'error' => 'File type not allowed',
                'mime_type' => $mimeType,
                'allowed_types' => $allowedMimeTypes
            ];
        }

        // Check file extension
        $allowedExtensions = config('security.file_upload.allowed_extensions', []);
        if (!empty($allowedExtensions) && !in_array($extension, $allowedExtensions)) {
            $this->securityService->logSecurityEvent('file_upload_extension_violation', [
                'file_name' => $fileName,
                'extension' => $extension,
                'allowed_extensions' => $allowedExtensions
            ]);

            return [
                'valid' => false,
                'error' => 'File extension not allowed',
                'extension' => $extension,
                'allowed_extensions' => $allowedExtensions
            ];
        }

        // Check for malicious file names
        if ($this->containsMaliciousPatterns($fileName)) {
            $this->securityService->logSecurityEvent('file_upload_malicious_name', [
                'file_name' => $fileName,
                'pattern_type' => 'malicious_filename'
            ]);

            return [
                'valid' => false,
                'error' => 'File name contains malicious patterns',
                'file_name' => $fileName
            ];
        }

        return ['valid' => true];
    }

    /**
     * Scan file for malware
     */
    private function scanForMalware(UploadedFile $file): array
    {
        $fileName = $file->getClientOriginalName();
        $fileContent = file_get_contents($file->getRealPath());

        // Check for malware scanning configuration
        if (!config('security.file_upload.malware_scanning', false)) {
            return ['clean' => true];
        }

        // Basic malware pattern detection
        $malwarePatterns = [
            'php_shell' => ['/<\?php.*system\s*\(/i', '/<\?php.*exec\s*\(/i', '/<\?php.*shell_exec\s*\(/i'],
            'javascript_malware' => ['/eval\s*\(/i', '/document\.write\s*\(/i', '/window\.open\s*\(/i'],
            'suspicious_strings' => ['/base64_decode\s*\(/i', '/gzinflate\s*\(/i', '/str_rot13\s*\(/i']
        ];

        foreach ($malwarePatterns as $type => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $fileContent)) {
                    $this->securityService->logSecurityEvent('malware_detected', [
                        'file_name' => $fileName,
                        'malware_type' => $type,
                        'pattern' => $pattern
                    ]);

                    return [
                        'clean' => false,
                        'error' => 'Malware detected in file',
                        'malware_type' => $type,
                        'file_name' => $fileName
                    ];
                }
            }
        }

        return ['clean' => true];
    }

    /**
     * Generate secure filename
     */
    private function generateSecureFileName(string $originalName, string $extension): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $randomString = Str::random(16);
        $sanitizedName = preg_replace('/[^a-zA-Z0-9\-_\.]/', '_', $originalName);
        
        return $timestamp . '_' . $randomString . '_' . $sanitizedName;
    }

    /**
     * Store file securely
     */
    private function storeFileSecurely(UploadedFile $file, string $destination, string $secureFileName): array
    {
        try {
            // Generate file hash
            $fileHash = hash_file('sha256', $file->getRealPath());

            // Store file
            $path = $file->storeAs($destination, $secureFileName, 'local');

            // Encrypt file if configured
            if (config('security.file_upload.encrypt_files', false)) {
                $fullPath = Storage::disk('local')->path($path);
                $this->encryptionService->encryptFile($fullPath);
            }

            return [
                'success' => true,
                'path' => $path,
                'hash' => $fileHash
            ];
        } catch (\Exception $e) {
            Log::error('File storage failed: ' . $e->getMessage(), [
                'file_name' => $secureFileName,
                'destination' => $destination
            ]);

            return [
                'success' => false,
                'error' => 'File storage failed',
                'exception' => $e->getMessage()
            ];
        }
    }

    /**
     * Check for malicious patterns in filename
     */
    private function containsMaliciousPatterns(string $fileName): bool
    {
        $maliciousPatterns = [
            '/\.\.\//', // Path traversal
            '/\.\.\\\\/', // Windows path traversal
            '/%2e%2e%2f/', // URL encoded path traversal
            '/<script/i', // XSS
            '/javascript:/i', // JavaScript protocol
            '/vbscript:/i', // VBScript protocol
            '/data:/i', // Data URI
            '/\b(cmd|command|exec|system|shell)\b/i' // Command execution
        ];

        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $fileName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get file upload statistics
     */
    public function getUploadStatistics(): array
    {
        return [
            'total_uploads' => cache('file_upload_count', 0),
            'blocked_uploads' => cache('file_upload_blocked', 0),
            'malware_detected' => cache('malware_detected_count', 0),
            'size_violations' => cache('file_size_violations', 0),
            'type_violations' => cache('file_type_violations', 0)
        ];
    }

    /**
     * Clean up old files
     */
    public function cleanupOldFiles(string $directory, int $daysOld = 30): int
    {
        $deletedCount = 0;
        $cutoffDate = now()->subDays($daysOld);

        try {
            $files = Storage::disk('local')->files($directory);

            foreach ($files as $file) {
                $lastModified = Storage::disk('local')->lastModified($file);
                
                if ($lastModified < $cutoffDate->timestamp) {
                    Storage::disk('local')->delete($file);
                    $deletedCount++;

                    $this->securityService->logSecurityEvent('old_file_cleaned', [
                        'file_path' => $file,
                        'last_modified' => date('Y-m-d H:i:s', $lastModified),
                        'cutoff_date' => $cutoffDate->toISOString()
                    ]);
                }
            }

            Log::info("Cleaned up {$deletedCount} old files from {$directory}");
        } catch (\Exception $e) {
            Log::error('File cleanup failed: ' . $e->getMessage());
        }

        return $deletedCount;
    }
}
