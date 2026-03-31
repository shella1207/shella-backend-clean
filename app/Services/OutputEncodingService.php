<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * OutputEncodingService
 *
 * Comprehensive output encoding service
 * Implements NASA-level output security
 */
class OutputEncodingService
{
    private SecurityMonitoringService $securityService;

    public function __construct(SecurityMonitoringService $securityService)
    {
        $this->securityService = $securityService;
    }

    /**
     * Encode output for HTML context
     */
    public function encodeForHtml($data): mixed
    {
        if (is_array($data)) {
            return array_map([$this, 'encodeForHtml'], $data);
        }

        if (is_string($data)) {
            return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $data;
    }

    /**
     * Encode output for JavaScript context
     */
    public function encodeForJavaScript($data): mixed
    {
        if (is_array($data)) {
            return array_map([$this, 'encodeForJavaScript'], $data);
        }

        if (is_string($data)) {
            // JSON encode and remove quotes
            $encoded = json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            return substr($encoded, 1, -1); // Remove surrounding quotes
        }

        return $data;
    }

    /**
     * Encode output for URL context
     */
    public function encodeForUrl($data): mixed
    {
        if (is_array($data)) {
            return array_map([$this, 'encodeForUrl'], $data);
        }

        if (is_string($data)) {
            return urlencode($data);
        }

        return $data;
    }

    /**
     * Encode output for CSS context
     */
    public function encodeForCss($data): mixed
    {
        if (is_array($data)) {
            return array_map([$this, 'encodeForCss'], $data);
        }

        if (is_string($data)) {
            // CSS encoding - escape special characters
            return preg_replace('/[^a-zA-Z0-9\s\-_\.]/', '', $data);
        }

        return $data;
    }

    /**
     * Encode output for SQL context (parameterized queries)
     */
    public function encodeForSql($data): mixed
    {
        if (is_array($data)) {
            return array_map([$this, 'encodeForSql'], $data);
        }

        if (is_string($data)) {
            // For parameterized queries, just return the data
            // The actual encoding should be handled by the database driver
            return $data;
        }

        return $data;
    }

    /**
     * Sanitize output for different contexts
     */
    public function sanitizeOutput($data, string $context = 'html'): mixed
    {
        switch ($context) {
            case 'html':
                return $this->encodeForHtml($data);
            case 'javascript':
                return $this->encodeForJavaScript($data);
            case 'url':
                return $this->encodeForUrl($data);
            case 'css':
                return $this->encodeForCss($data);
            case 'sql':
                return $this->encodeForSql($data);
            default:
                return $this->encodeForHtml($data);
        }
    }

    /**
     * Validate and encode JSON response
     */
    public function encodeJsonResponse($data): string
    {
        // Ensure data is JSON serializable
        $jsonData = json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->securityService->logSecurityEvent('json_encoding_error', [
                'error' => json_last_error_msg(),
                'data_type' => gettype($data)
            ]);

            return json_encode(['error' => 'Invalid data format']);
        }

        return $jsonData;
    }

    /**
     * Encode XML output
     */
    public function encodeXmlOutput($data): string
    {
        if (is_array($data)) {
            $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $xml .= '<root>' . "\n";
            $xml .= $this->arrayToXml($data);
            $xml .= '</root>';
            return $xml;
        }

        return htmlspecialchars($data, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * Convert array to XML
     */
    private function arrayToXml(array $data, string $parentKey = ''): string
    {
        $xml = '';

        foreach ($data as $key => $value) {
            $key = $this->sanitizeXmlTag($key);
            
            if (is_array($value)) {
                $xml .= "<{$key}>\n";
                $xml .= $this->arrayToXml($value, $key);
                $xml .= "</{$key}>\n";
            } else {
                $xml .= "<{$key}>" . htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8') . "</{$key}>\n";
            }
        }

        return $xml;
    }

    /**
     * Sanitize XML tag names
     */
    private function sanitizeXmlTag(string $tag): string
    {
        // Remove invalid characters for XML tags
        $tag = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $tag);
        
        // Ensure tag starts with a letter or underscore
        if (!preg_match('/^[a-zA-Z_]/', $tag)) {
            $tag = 'tag_' . $tag;
        }

        return $tag;
    }

    /**
     * Encode CSV output
     */
    public function encodeCsvOutput(array $data): string
    {
        if (empty($data)) {
            return '';
        }

        $output = fopen('php://temp', 'r+');

        // Write headers
        if (!empty($data)) {
            $headers = array_keys($data[0]);
            fputcsv($output, $headers);
        }

        // Write data rows
        foreach ($data as $row) {
            $encodedRow = array_map(function($value) {
                return $this->encodeForCsv($value);
            }, $row);
            fputcsv($output, $encodedRow);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * Encode value for CSV
     */
    private function encodeForCsv($value): string
    {
        if (is_string($value)) {
            // Remove control characters
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
            return $value;
        }

        return (string) $value;
    }

    /**
     * Validate output for security
     */
    public function validateOutput($data): bool
    {
        if (is_string($data)) {
            // Check for potential XSS patterns
            $xssPatterns = [
                '/<script/i',
                '/javascript:/i',
                '/on\w+\s*=/i',
                '/vbscript:/i',
                '/<iframe/i',
                '/<object/i',
                '/<embed/i'
            ];

            foreach ($xssPatterns as $pattern) {
                if (preg_match($pattern, $data)) {
                    $this->securityService->logSecurityEvent('potential_xss_in_output', [
                        'pattern' => $pattern,
                        'data_preview' => Str::limit($data, 100)
                    ]);
                    return false;
                }
            }
        }

        return true;
    }
}
