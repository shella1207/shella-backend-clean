<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * InputValidationService
 *
 * Comprehensive input validation and sanitization service
 * Implements NASA-level input security
 */
class InputValidationService
{
    private SecurityMonitoringService $securityService;

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Validate and sanitize request input
     */
    public function validateInput(Request $request): array
    {
        $input = $request->all();
        $sanitized = [];

        foreach ($input as $key => $value) {
            $sanitized[$key] = $this->sanitizeValue($value, $key);
        }

        // Log validation attempt
        $this->securityService->logSecurityEvent('input_validation', [
            'original_input' => $this->truncateForLogging($input),
            'sanitized_input' => $this->truncateForLogging($sanitized),
            'validation_rules' => $this->getValidationRules($request)
        ]);

        return $sanitized;
    }

    /**
     * Sanitize individual value
     */
    private function sanitizeValue($value, string $fieldName): mixed
    {
        if (is_array($value)) {
            return array_map(function($item) use ($fieldName) {
                return $this->sanitizeValue($item, $fieldName);
            }, $value);
        }

        if (!is_string($value)) {
            return $value;
        }

        // Check for malicious patterns
        if ($this->containsMaliciousPatterns($value, $fieldName)) {
            $this->securityService->logSecurityEvent('malicious_input_detected', [
                'field_name' => $fieldName,
                'value' => $this->truncateForLogging($value),
                'pattern_type' => $this->detectMaliciousPattern($value)
            ]);

            // Return sanitized version
            return $this->applySanitization($value, $fieldName);
        }

        return $this->applySanitization($value, $fieldName);
    }

    /**
     * Check for malicious patterns
     */
    private function containsMaliciousPatterns(string $value, string $fieldName): bool
    {
        $maliciousPatterns = [
            'sql_injection' => [
                '/union\s+select/i',
                '/drop\s+table/i',
                '/insert\s+into/i',
                '/delete\s+from/i',
                '/update\s+set/i',
                '/exec\s*\(/i',
                '/eval\s*\(/i',
                '/\b(select|insert|update|delete|drop|create|alter|exec|execute)\b/i'
            ],
            'xss' => [
                '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/i',
                '/javascript:/i',
                '/on\w+\s*=/i',
                '/vbscript:/i',
                '/<iframe/i',
                '/<object/i',
                '/<embed/i'
            ],
            'command_injection' => [
                '/\b(cmd|command|exec|system|shell_exec|passthru|eval|assert)\s*\(/i',
                '/\|\s*\w+/',
                '/;\s*\w+/',
                '/`.*`/',
                '/\$\(.*\)/'
            ],
            'path_traversal' => [
                '/\.\.\//',
                '/\.\.\\\\/',
                '/%2e%2e%2f/',
                '/%2e%2e%5c/'
            ]
        ];

        foreach ($maliciousPatterns as $type => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Detect malicious pattern type
     */
    private function detectMaliciousPattern(string $value): string
    {
        $patterns = [
            'sql_injection' => ['/union\s+select/i', '/drop\s+table/i'],
            'xss' => ['/<script/i', '/javascript:/i'],
            'command_injection' => ['/\bexec\s*\(/i', '/\|\s*\w+/'],
            'path_traversal' => ['/\.\.\//', '/\.\.\\\\/']
        ];

        foreach ($patterns as $type => $typePatterns) {
            foreach ($typePatterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    return $type;
                }
            }
        }

        return 'unknown';
    }

    /**
     * Apply sanitization to value
     */
    private function applySanitization(string $value, string $fieldName): string
    {
        // Remove null bytes
        $value = str_replace("\0", '', $value);

        // HTML encode special characters
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove control characters
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);

        // Trim whitespace
        $value = trim($value);

        // Apply field-specific sanitization
        $value = $this->applyFieldSpecificSanitization($value, $fieldName);

        return $value;
    }

    /**
     * Apply field-specific sanitization
     */
    private function applyFieldSpecificSanitization(string $value, string $fieldName): string
    {
        $fieldName = strtolower($fieldName);

        // Email fields
        if (Str::contains($fieldName, ['email', 'mail'])) {
            return filter_var($value, FILTER_SANITIZE_EMAIL);
        }

        // URL fields
        if (Str::contains($fieldName, ['url', 'link', 'website'])) {
            return filter_var($value, FILTER_SANITIZE_URL);
        }

        // Phone fields
        if (Str::contains($fieldName, ['phone', 'mobile', 'tel'])) {
            return preg_replace('/[^0-9+\-\(\)\s]/', '', $value);
        }

        // Name fields
        if (Str::contains($fieldName, ['name', 'first', 'last'])) {
            return preg_replace('/[^a-zA-Z\s\-\.]/', '', $value);
        }

        // Numeric fields
        if (Str::contains($fieldName, ['id', 'count', 'number', 'amount', 'price'])) {
            return preg_replace('/[^0-9\.]/', '', $value);
        }

        return $value;
    }

    /**
     * Get validation rules for request
     */
    private function getValidationRules(Request $request): array
    {
        // Return basic validation rules
        // This can be enhanced with Laravel's validation system
        return [
            'general' => [
                'max_length' => 1000,
                'allowed_chars' => 'alphanumeric, spaces, basic punctuation'
            ]
        ];
    }

    /**
     * Truncate data for logging
     */
    private function truncateForLogging($data, int $maxLength = 200): mixed
    {
        if (is_string($data)) {
            return Str::limit($data, $maxLength);
        }

        if (is_array($data)) {
            return array_map(function($item) use ($maxLength) {
                return $this->truncateForLogging($item, $maxLength);
            }, $data);
        }

        return $data;
    }

    /**
     * Validate file upload
     */
    public function validateFileUpload($file, array $allowedTypes = [], int $maxSize = 10485760): bool
    {
        if (!$file || !$file->isValid()) {
            return false;
        }

        // Check file size
        if ($file->getSize() > $maxSize) {
            $this->securityService->logSecurityEvent('file_upload_size_violation', [
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'max_size' => $maxSize
            ]);
            return false;
        }

        // Check file type
        $mimeType = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        $allowedMimeTypes = $allowedTypes ?: config('security.file_upload.allowed_mime_types', []);
        $allowedExtensions = config('security.file_upload.allowed_extensions', []);

        if (!empty($allowedMimeTypes) && !in_array($mimeType, $allowedMimeTypes)) {
            $this->securityService->logSecurityEvent('file_upload_type_violation', [
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $mimeType,
                'allowed_types' => $allowedMimeTypes
            ]);
            return false;
        }

        if (!empty($allowedExtensions) && !in_array($extension, $allowedExtensions)) {
            $this->securityService->logSecurityEvent('file_upload_extension_violation', [
                'file_name' => $file->getClientOriginalName(),
                'extension' => $extension,
                'allowed_extensions' => $allowedExtensions
            ]);
            return false;
        }

        return true;
    }
}
