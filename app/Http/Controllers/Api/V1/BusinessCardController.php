<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;

/**
 * Business Card Reader Controller
 * 
 * This controller handles business card image processing using the Python OCR script.
 * It accepts image uploads, processes them through the card.py script, and returns
 * structured business card information.
 * 
 * @author Aziz (24 years old developer with memes)
 */
class BusinessCardController extends Controller
{
    /**
     * Process business card image
     * 
     * Accepts either an image file (jpg, png, etc.) OR an image URL (imgbb, etc.)
     * and processes it through the Python business card reader script to extract
     * structured information.
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function processCard(Request $request)
    {
        // Validate - accept either image file OR image_url
        $validator = Validator::make($request->all(), [
            'image' => 'required_without:image_url|image|mimes:jpeg,jpg,png,gif,webp|max:10240', // 10MB max
            'image_url' => 'required_without:image|url|max:2048', // URL validation
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $tempImagePath = null;
        
        try {
            // Make sure temp directory exists
            $tempDir = storage_path('app/temp');
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
            
            // Handle either file upload OR URL
            if ($request->hasFile('image')) {
                // aziz: Classic file upload path - the OG way 🔥
                $image = $request->file('image');
                $extension = $image->getClientOriginalExtension();
                $tempImagePath = storage_path('app/temp/' . uniqid('card_') . '.' . $extension);
                
                // Move uploaded file to temp location
                $image->move($tempDir, basename($tempImagePath));
                
            } elseif ($request->has('image_url')) {
                // aziz: URL path - download the image first, then process it like a boss 🔥
                $imageUrl = $request->input('image_url');
                
                // Validate URL format
                if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Invalid image URL format'
                    ], 422);
                }
                
                // Download image from URL - with timeout to avoid hanging forever
                $imageResponse = Http::timeout(30)->get($imageUrl);
                
                if (!$imageResponse->successful()) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Failed to download image from URL',
                        'error' => 'HTTP ' . $imageResponse->status()
                    ], 422);
                }
                
                $imageContent = $imageResponse->body();
                if (empty($imageContent)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Empty image content from URL'
                    ], 422);
                }
                
                // Determine file extension from URL or Content-Type
                $extension = 'jpg'; // default
                $contentType = $imageResponse->header('Content-Type');
                
                if (strpos($contentType, 'jpeg') !== false || strpos($contentType, 'jpg') !== false) {
                    $extension = 'jpg';
                } elseif (strpos($contentType, 'png') !== false) {
                    $extension = 'png';
                } elseif (strpos($contentType, 'gif') !== false) {
                    $extension = 'gif';
                } elseif (strpos($contentType, 'webp') !== false) {
                    $extension = 'webp';
                } else {
                    // Try to get extension from URL
                    $urlPath = parse_url($imageUrl, PHP_URL_PATH);
                    if ($urlPath) {
                        $urlExtension = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));
                        if (in_array($urlExtension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                            $extension = $urlExtension === 'jpeg' ? 'jpg' : $urlExtension;
                        }
                    }
                }
                
                // Save downloaded image to temp location
                $tempImagePath = storage_path('app/temp/' . uniqid('card_url_') . '.' . $extension);
                file_put_contents($tempImagePath, $imageContent);
            } else {
                // This shouldn't happen due to validation, but just in case
                return response()->json([
                    'status' => false,
                    'message' => 'Either image file or image_url must be provided'
                ], 422);
            }
            
            // Get the Python script path - it's in the root directory
            $pythonScript = base_path('card.py');
            
            // Check if Python script exists
            if (!file_exists($pythonScript)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Business card processing script not found'
                ], 500);
            }
            
            // Execute Python script - this is where the magic happens
            // Using Process facade for secure execution (no shell injection vulnerabilities)
            // aziz: Added timeout and better error handling - Python can be slow sometimes 🔥
            // Set API_MODE environment variable so Python script outputs clean JSON
            $process = Process::timeout(120)
                ->env(['API_MODE' => 'true'])
                ->run([
                    'python3',
                    $pythonScript,
                    $tempImagePath
                ]);
            
            // Get both stdout and stderr for better debugging
            $output = $process->output();
            $errorOutput = $process->errorOutput();
            $exitCode = $process->exitCode();
            
            // Log execution details for debugging
            Log::info('Python script execution', [
                'exit_code' => $exitCode,
                'output_length' => strlen($output),
                'error_length' => strlen($errorOutput),
                'image_path' => $tempImagePath,
                'script_path' => $pythonScript
            ]);
            
            // Check if process failed
            if ($process->failed()) {
                Log::error('Business card processing failed', [
                    'error' => $errorOutput,
                    'stdout' => $output,
                    'exit_code' => $exitCode,
                    'image_path' => $tempImagePath
                ]);
                
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to process business card image',
                    'error' => $errorOutput ?: 'Script execution failed with no error output',
                    'exit_code' => $exitCode,
                    'debug' => [
                        'stdout' => substr($output, 0, 500),
                        'stderr' => substr($errorOutput, 0, 500)
                    ]
                ], 500);
            }
            
            // If output is empty, check stderr - sometimes Python outputs errors to stderr
            if (empty($output) && !empty($errorOutput)) {
                Log::warning('Python script produced no stdout, but has stderr', [
                    'stderr' => $errorOutput
                ]);
                // Sometimes Python libraries output warnings to stderr, but script still works
                // Try to continue, but log it
            }
            
            // If both outputs are empty, something is very wrong
            if (empty($output) && empty($errorOutput)) {
                Log::error('Python script produced no output at all', [
                    'exit_code' => $exitCode,
                    'image_path' => $tempImagePath,
                    'script_exists' => file_exists($pythonScript)
                ]);
                
                return response()->json([
                    'status' => false,
                    'message' => 'Python script produced no output',
                    'error' => 'Script execution completed but returned no output. Check if Python dependencies are installed.',
                    'exit_code' => $exitCode,
                    'hint' => 'Python dependencies may be missing. Install with: pip3 install pillow transformers pytesseract pyzbar opencv-python'
                ], 500);
            }
            
            // Check for common Python dependency errors in stderr
            if (!empty($errorOutput) && (
                strpos($errorOutput, 'ModuleNotFoundError') !== false ||
                strpos($errorOutput, 'No module named') !== false ||
                strpos($errorOutput, 'ImportError') !== false
            )) {
                Log::error('Python dependencies missing', [
                    'error' => $errorOutput
                ]);
                
                return response()->json([
                    'status' => false,
                    'message' => 'Python dependencies are missing',
                    'error' => 'Required Python modules are not installed',
                    'stderr' => substr($errorOutput, 0, 500),
                    'hint' => 'Install dependencies with: pip3 install pillow transformers pytesseract pyzbar opencv-python numpy'
                ], 500);
            }
            
            // The Python script prints debug messages, so we need to extract JSON from the output
            // Look for JSON object in the output (might be mixed with print statements)
            $result = null;
            
            // Try to find JSON object in output - look for the main JSON structure
            // The script outputs JSON with json.dumps(), so look for { ... } pattern
            if (preg_match('/\{[\s\S]*\}/', $output, $matches)) {
                $jsonString = $matches[0];
                $result = json_decode($jsonString, true);
            }
            
            // If still no valid JSON, try parsing the whole output
            if (json_last_error() !== JSON_ERROR_NONE || !$result) {
                $result = json_decode($output, true);
            }
            
            // If still no valid JSON, return error with raw output for debugging
            if (json_last_error() !== JSON_ERROR_NONE || !$result) {
                Log::error('Failed to parse Python script output', [
                    'output' => $output,
                    'error_output' => $errorOutput,
                    'output_length' => strlen($output),
                    'json_error' => json_last_error_msg(),
                    'exit_code' => $exitCode
                ]);
                
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to parse script output as JSON',
                    'raw_output' => substr($output, 0, 1000), // Limit output length
                    'error_output' => substr($errorOutput, 0, 1000),
                    'exit_code' => $exitCode,
                    'debug_info' => [
                        'output_length' => strlen($output),
                        'error_length' => strlen($errorOutput),
                        'json_error' => json_last_error_msg()
                    ]
                ], 500);
            }
            
            // Success! Return the processed data
            return response()->json([
                'status' => true,
                'message' => 'Business card processed successfully',
                'data' => $result
            ], 200);
            
        } catch (\Exception $e) {
            // Log the error for debugging
            Log::error('Business card processing exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => false,
                'message' => 'An error occurred while processing the business card',
                'error' => $e->getMessage()
            ], 500);
            
        } finally {
            // Clean up temporary file - important to not leave junk files around
            if ($tempImagePath && file_exists($tempImagePath)) {
                @unlink($tempImagePath);
            }
        }
    }
}

