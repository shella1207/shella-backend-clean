<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

/**
 * Document Extraction Service
 * 
 * Calls Python OCR service to extract structured data from documents
 */
class DocumentExtractionService
{
    /**
     * Python script path
     */
    private string $pythonScriptPath;

    /**
     * Python executable path (default: python3)
     */
    private string $pythonExecutable;

    public function __construct()
    {
        $this->pythonScriptPath = base_path('python-services/document_extractor.py');
        $this->pythonExecutable = config('services.python_executable', 'python3');
    }

    /**
     * Extract data from document
     * 
     * @param string $filePath Full path to the document file
     * @param string $documentType 'iban_doc', 'national_address_doc', or 'receipt'
     * @return array|null Extracted data or null on failure
     */
    public function extract(string $filePath, string $documentType): ?array
    {
        // Validate file exists
        if (!file_exists($filePath)) {
            Log::error("Document extraction failed: File not found", [
                'file_path' => $filePath,
                'document_type' => $documentType
            ]);
            return null;
        }

        // Validate document type
        $validTypes = ['iban_doc', 'national_address_doc', 'receipt'];
        if (!in_array($documentType, $validTypes)) {
            Log::error("Document extraction failed: Invalid document type", [
                'document_type' => $documentType
            ]);
            return null;
        }

        try {
            // Build command
            $command = [
                $this->pythonExecutable,
                $this->pythonScriptPath,
                $filePath,
                $documentType
            ];

            // Execute Python script
            $process = new Process($command);
            $process->setTimeout(60); // 60 seconds timeout
            $process->run();

            if (!$process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            // Parse JSON output
            $output = $process->getOutput();
            $result = json_decode($output, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception("Failed to parse JSON output: " . json_last_error_msg());
            }

            if (!isset($result['success']) || !$result['success']) {
                Log::warning("Document extraction returned error", [
                    'file_path' => $filePath,
                    'document_type' => $documentType,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);
                return null;
            }

            return $result['data'] ?? null;

        } catch (\Exception $e) {
            Log::error("Document extraction failed", [
                'file_path' => $filePath,
                'document_type' => $documentType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Extract data from uploaded document (using Storage path)
     * 
     * @param string $storagePath Storage path (e.g., 'documents/file.pdf')
     * @param string $documentType
     * @return array|null
     */
    public function extractFromStorage(string $storagePath, string $documentType): ?array
    {
        $fullPath = Storage::disk('public')->path($storagePath);
        return $this->extract($fullPath, $documentType);
    }
}
