<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\FileUploadSecurityService;
use App\Services\SecurityMonitoringService;

/**
 * FileUploadSecurity Middleware
 *
 * Enhanced file upload security middleware
 * Implements NASA-level file protection
 */
class FileUploadSecurity
{
    private FileUploadSecurityService $fileUploadService;
    private SecurityMonitoringService $securityService;

    public function __construct(
        FileUploadSecurityService $fileUploadService,
        SecurityMonitoringService $securityService
    ) {
        $this->fileUploadService = $fileUploadService;
        $this->securityService = $securityService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip for API routes to maintain compatibility
        if ($request->is('api/*')) {
            return $next($request);
        }

        // Check if request contains file uploads
        if ($request->hasFile('file') || $request->hasFile('files')) {
            $this->processFileUploads($request);
        }

        return $next($request);
    }

    /**
     * Process file uploads in request
     */
    private function processFileUploads(Request $request): void
    {
        $files = [];

        // Handle single file upload
        if ($request->hasFile('file')) {
            $files[] = $request->file('file');
        }

        // Handle multiple file uploads
        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
            if (is_array($uploadedFiles)) {
                $files = array_merge($files, $uploadedFiles);
            } else {
                $files[] = $uploadedFiles;
            }
        }

        // Process each file
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $result = $this->fileUploadService->processFileUpload($file);
                
                if (!$result['success']) {
                    $this->securityService->logSecurityEvent('file_upload_rejected', [
                        'file_name' => $file->getClientOriginalName(),
                        'error' => $result['error'] ?? 'Unknown error',
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType()
                    ]);
                }
            }
        }
    }
}
