<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;

/**
 * Standardized API Response Trait
 * 
 * Silicon Valley grade response formatting with Arabic/English support
 * Consistent {success, data, message} structure across all endpoints
 */
trait ApiResponse
{
    /**
     * Success response with data
     * 
     * @param mixed $data
     * @param string|null $message
     * @param int $statusCode
     * @return JsonResponse
     */
    protected function successResponse($data = null, ?string $message = null, int $statusCode = 200): JsonResponse
    {
        $response = [
            'success' => true,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        if ($message !== null) {
            $response['message'] = $this->translateMessage($message);
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Error response
     * 
     * @param string|array $message
     * @param int $statusCode
     * @param mixed $errors
     * @return JsonResponse
     */
    protected function errorResponse($message, int $statusCode = 400, $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => is_array($message) ? $this->translateMessage($message[0] ?? 'An error occurred') : $this->translateMessage($message),
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Translate message based on locale (Arabic/English)
     * 
     * @param string $key
     * @return string
     */
    protected function translateMessage(string $key): string
    {
        // If key contains Arabic characters, return as-is
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $key)) {
            return $key;
        }

        // Use Laravel's translation system
        $locale = App::getLocale();
        
        // Try to translate using messages.php
        if (function_exists('translate')) {
            return translate($key);
        }

        // Fallback to Laravel's trans helper
        $translated = trans("messages.{$key}");
        
        // If translation not found, return key formatted nicely
        if ($translated === "messages.{$key}") {
            return ucfirst(str_replace('_', ' ', $key));
        }

        return $translated;
    }

    /**
     * Validation error response
     * 
     * @param \Illuminate\Contracts\Validation\Validator $validator
     * @return JsonResponse
     */
    protected function validationErrorResponse($validator): JsonResponse
    {
        $errors = [];
        foreach ($validator->errors()->getMessages() as $field => $messages) {
            $errors[] = [
                'field' => $field,
                'message' => $this->translateMessage($messages[0] ?? 'Validation failed'),
            ];
        }

        return $this->errorResponse('Validation failed', 422, $errors);
    }

    /**
     * Not found response
     * 
     * @param string|null $resource
     * @return JsonResponse
     */
    protected function notFoundResponse(?string $resource = null): JsonResponse
    {
        $message = $resource 
            ? $this->translateMessage("{$resource}_not_found")
            : $this->translateMessage('not_found');

        return $this->errorResponse($message, 404);
    }

    /**
     * Unauthorized response
     * 
     * @param string|null $message
     * @return JsonResponse
     */
    protected function unauthorizedResponse(?string $message = null): JsonResponse
    {
        $message = $message ?? $this->translateMessage('unauthorized');
        return $this->errorResponse($message, 401);
    }

    /**
     * Forbidden response
     * 
     * @param string|null $message
     * @return JsonResponse
     */
    protected function forbiddenResponse(?string $message = null): JsonResponse
    {
        $message = $message ?? $this->translateMessage('forbidden');
        return $this->errorResponse($message, 403);
    }
}







