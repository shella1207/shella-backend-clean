<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * SanitizeHeaders Middleware
 * 
 * This middleware cleans up malformed headers that might contain newlines
 * or other invalid characters that could cause HTTP parsing errors.
 */
class SanitizeHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Get all headers
        $headers = $request->headers->all();
        
        // Clean up headers that might contain newlines
        foreach ($headers as $name => $values) {
            if (is_array($values)) {
                $cleanedValues = [];
                foreach ($values as $index => $value) {
                    // Remove newlines, carriage returns, and any other problematic characters
                    $cleanedValue = str_replace(["\r", "\n", "\r\n", "\0", "\t"], '', $value);
                    $cleanedValue = trim($cleanedValue);
                    
                    // Only add non-empty values
                    if (!empty($cleanedValue)) {
                        $cleanedValues[] = $cleanedValue;
                    }
                }
                
                // Replace the header with cleaned values
                if (!empty($cleanedValues)) {
                    $request->headers->remove($name);
                    $request->headers->set($name, $cleanedValues);
                } else {
                    $request->headers->remove($name);
                }
            } else {
                // Single value
                $cleanedValue = str_replace(["\r", "\n", "\r\n", "\0", "\t"], '', $values);
                $cleanedValue = trim($cleanedValue);
                
                if (!empty($cleanedValue)) {
                    $request->headers->set($name, $cleanedValue);
                } else {
                    $request->headers->remove($name);
                }
            }
        }
        
        return $next($request);
    }
}
