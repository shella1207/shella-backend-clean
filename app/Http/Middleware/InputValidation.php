<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\InputValidationService;
use App\Services\SecurityMonitoringService;

/**
 * InputValidation Middleware
 *
 * Comprehensive input validation and sanitization middleware
 * Implements NASA-level input security
 */
class InputValidation
{
    private InputValidationService $inputValidationService;
    private SecurityMonitoringService $securityService;

    public function __construct(
        InputValidationService $inputValidationService,
        SecurityMonitoringService $securityService
    ) {
        $this->inputValidationService = $inputValidationService;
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

        // Validate and sanitize input
        $sanitizedInput = $this->inputValidationService->validateInput($request);

        // Replace request input with sanitized version
        $request->replace($sanitizedInput);

        // Log validation completion
        $this->securityService->logSecurityEvent('input_validation_completed', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'input_count' => count($sanitizedInput)
        ]);

        return $next($request);
    }
}
