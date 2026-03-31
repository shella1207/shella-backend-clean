<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * NotificationLiteResource - Minimal payload for notification lists
 * 
 * Returns only essential fields:
 * - id, title, description (snippet), created_at
 */
class NotificationLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        $mode = $request->header('X-Response-Mode', 'standard');
        
        if ($mode === 'minimal') {
            return $this->getMinimalData($request);
        }
        
        return $this->getStandardData($request);
    }
    
    /**
     * Minimal mode: Only essential fields with shortened description
     */
    protected function getMinimalData(Request $request): array
    {
        $description = $this->description ?? '';
        $descriptionSnippet = mb_strlen($description) > 100 
            ? mb_substr($description, 0, 100) . '...' 
            : $description;
        
        return [
            'id' => (int) ($this->id ?? 0),
            'title' => (string) ($this->title ?? ''),
            'description' => $descriptionSnippet,
            'created_at' => $this->created_at ? 
                (is_string($this->created_at) ? $this->created_at : $this->created_at->toDateTimeString()) : 
                null,
        ];
    }
    
    /**
     * Standard mode: Full notification data (backward compatible)
     */
    protected function getStandardData(Request $request): array
    {
        // Return full notification data
        if (is_object($this->resource) && method_exists($this->resource, 'toArray')) {
            return $this->resource->toArray();
        }
        
        // For stdClass objects from raw queries
        return (array) $this->resource;
    }
}
