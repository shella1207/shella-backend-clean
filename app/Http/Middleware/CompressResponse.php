<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * CompressResponse Middleware
 * 
 * Implements response compression for reduced bandwidth usage
 * Compresses responses using gzip when supported by the client
 */
class CompressResponse
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        
        // Check if client supports compression
        if ($this->shouldCompressResponse($request, $response)) {
            $this->compressResponse($response);
        }
        
        return $response;
    }
    
    /**
     * Determine if response should be compressed
     *
     * @param Request $request
     * @param mixed $response
     * @return bool
     */
    private function shouldCompressResponse(Request $request, $response): bool
    {
        // Check if client accepts gzip encoding
        $acceptEncoding = $request->header('Accept-Encoding');
        if (!$acceptEncoding || strpos($acceptEncoding, 'gzip') === false) {
            return false;
        }
        
        // Skip compression for certain content types
        $contentType = $response->headers->get('Content-Type', '');
        $skipContentTypes = [
            'image/',
            'video/',
            'audio/',
            'application/pdf',
            'application/zip',
            'application/gzip',
            'application/x-gzip'
        ];
        
        foreach ($skipContentTypes as $skipType) {
            if (strpos($contentType, $skipType) === 0) {
                return false;
            }
        }
        
        // Skip compression for very small responses (under 1KB)
        $content = $response->getContent();
        if (strlen($content) < 1024) {
            return false;
        }
        
        // Skip compression for responses that are already compressed
        if ($response->headers->has('Content-Encoding')) {
            return false;
        }
        
        // Skip compression for responses with specific headers
        if ($response->headers->has('Cache-Control')) {
            $cacheControl = $response->headers->get('Cache-Control');
            if (strpos($cacheControl, 'no-transform') !== false) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Compress the response content
     *
     * @param mixed $response
     * @return void
     */
    private function compressResponse($response): void
    {
        try {
            $content = $response->getContent();
            
            // Compress content using gzip
            $compressed = gzencode($content, 9); // Maximum compression level
            
            if ($compressed !== false) {
                // Update response content and headers
                $response->setContent($compressed);
                $response->header('Content-Encoding', 'gzip');
                $response->header('Content-Length', strlen($compressed));
                $response->header('Vary', 'Accept-Encoding');
                
                // Log compression statistics
                $originalSize = strlen($content);
                $compressedSize = strlen($compressed);
                $compressionRatio = round((1 - ($compressedSize / $originalSize)) * 100, 2);
                
                Log::info('Response compressed', [
                    'original_size' => $this->formatBytes($originalSize),
                    'compressed_size' => $this->formatBytes($compressedSize),
                    'compression_ratio' => $compressionRatio . '%',
                    'savings' => $this->formatBytes($originalSize - $compressedSize)
                ]);
            } else {
                Log::warning('Failed to compress response content');
            }
        } catch (\Exception $e) {
            Log::error('Error compressing response', [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Format bytes to human readable format
     *
     * @param int $bytes
     * @return string
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }
    
    /**
     * Get compression statistics for a response
     *
     * @param mixed $response
     * @return array
     */
    public static function getCompressionStats($response): array
    {
        $content = $response->getContent();
        $originalSize = strlen($content);
        
        if ($response->headers->has('Content-Encoding') && 
            $response->headers->get('Content-Encoding') === 'gzip') {
            $compressedSize = $originalSize;
            $originalSize = strlen(gzdecode($content));
        } else {
            $compressedSize = strlen(gzencode($content, 9));
        }
        
        return [
            'original_size' => $originalSize,
            'compressed_size' => $compressedSize,
            'compression_ratio' => round((1 - ($compressedSize / $originalSize)) * 100, 2),
            'savings' => $originalSize - $compressedSize
        ];
    }
    
    /**
     * Check if content is already compressed
     *
     * @param string $content
     * @return bool
     */
    public static function isCompressed(string $content): bool
    {
        // Check for gzip magic number
        return substr($content, 0, 2) === "\x1f\x8b";
    }
    
    /**
     * Get compression level for different content types
     *
     * @param string $contentType
     * @return int
     */
    public static function getCompressionLevel(string $contentType): int
    {
        // Use higher compression for text-based content
        $textContentTypes = [
            'text/html',
            'text/plain',
            'text/css',
            'text/javascript',
            'application/json',
            'application/xml',
            'application/javascript'
        ];
        
        foreach ($textContentTypes as $type) {
            if (strpos($contentType, $type) === 0) {
                return 9; // Maximum compression
            }
        }
        
        return 6; // Default compression level
    }
}
