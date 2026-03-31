<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Wishlist Item Resource
 * 
 * Extends SlimItemResource with wishlist-specific fields:
 * - unit_type: Unit type (e.g., "حبة")
 * - store_name: Store name
 * - available_time_starts: Availability start time
 * - available_time_ends: Availability end time
 * - nutrition: Nutrition object with calories (optional)
 * 
 * Reduces wishlist payload by 80-90% compared to full item object
 */
class WishlistItemResource extends SlimItemResource
{
    /**
     * Transform the resource into an array.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        // Get base fields from SlimItemResource
        $base = parent::toArray($request);
        
        // Add wishlist-specific fields
        $base['unit_type'] = $this->unit?->unit ?? null;
        $base['store_name'] = $this->store?->name ?? null;
        $base['available_time_starts'] = $this->available_time_starts ?? null;
        $base['available_time_ends'] = $this->available_time_ends ?? null;
        
        // Add nutrition if available (optional field)
        if ($this->itemNutritionValue && $this->itemNutritionValue->calories) {
            $base['nutrition'] = [
                'calories' => (float) $this->itemNutritionValue->calories
            ];
        } else {
            $base['nutrition'] = null;
        }
        
        return $base;
    }
}
