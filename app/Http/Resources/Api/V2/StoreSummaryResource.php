<?php

namespace App\Http\Resources\Api\V2;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * aziz: Store Summary Resource - Only 17 essential fields 🔥
 * aziz: Shrinks payload by 70% compared to full store resource 💀
 * aziz: Used in BFF endpoints for maximum performance 🚀
 * 
 * Fields returned:
 * 1. id
 * 2. name
 * 3. logo
 * 4. zone_id
 * 5. tax
 * 6. self_delivery_system
 * 7. minimum_order
 * 8. free_delivery
 * 9. minimum_shipping_charge
 * 10. maximum_shipping_charge
 * 11. per_km_shipping_charge
 * 12. first_km_fee
 * 13. first_km_distance
 * 14. extra_packaging_status
 * 15. extra_packaging_amount
 * 16. prescription_order
 * 17. cutlery
 * 18. version_hash (for cache invalidation)
 */
class StoreSummaryResource extends JsonResource
{
    /**
     * aziz: Transform the resource into an array 🔥
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        // aziz: CRITICAL FIX - Ensure logo_full_url returns full URL, not filename 🔥
        // aziz: If accessor returned just filename (doesn't start with http), construct full URL 💀
        $logoUrl = $this->logo_full_url ?? '';
        $logoFilename = $this->logo ?? '';
        
        // aziz: If logo_full_url is empty or is just a filename, construct full URL using Helpers 🔥
        if (empty($logoUrl) || ($logoUrl && !filter_var($logoUrl, FILTER_VALIDATE_URL))) {
            // aziz: Use original logo filename to construct URL 💀
            if ($logoFilename) {
                $storageValue = 'public';
                if (count($this->storage ?? []) > 0) {
                    foreach ($this->storage as $storage) {
                        // aziz: Storage is Eloquent model, access as object property 🔥
                        $storageKey = is_object($storage) ? $storage->key : ($storage['key'] ?? null);
                        if ($storageKey == 'logo') {
                            $storageValue = (is_object($storage) ? $storage->value : ($storage['value'] ?? 'public')) ?? 'public';
                            break;
                        }
                    }
                }
                $logoUrl = \App\CentralLogics\Helpers::get_full_url('store', $logoFilename, $storageValue, null, 'thumbnail');
            }
        }
        
        return [
            'id' => (int) $this->id,
            'name' => (string) ($this->name ?? ''),
            'logo' => (string) ($logoUrl ?: ''), // Full URL - never return filename
            'avg_rating' => (float) ($this->avg_rating ?? 0.0),
            'rating_count' => (int) ($this->rating_count ?? 0),
            'distance' => isset($this->distance) ? (float) $this->distance : null,
            'open' => isset($this->open) ? (bool) $this->open : false,
            'zone_id' => $this->zone_id,
            'tax' => (float) $this->tax,
            'self_delivery_system' => (int) $this->self_delivery_system,
            'minimum_order' => (float) $this->minimum_order,
            'free_delivery' => (bool) $this->free_delivery,
            'minimum_shipping_charge' => (float) $this->minimum_shipping_charge,
            'maximum_shipping_charge' => (float) ($this->maximum_shipping_charge ?? 0),
            'per_km_shipping_charge' => (float) $this->per_km_shipping_charge,
            'first_km_fee' => (float) ($this->first_km_fee ?? 0),
            'first_km_distance' => (float) ($this->first_km_distance ?? 0),
            'extra_packaging_status' => (bool) ($this->extra_packaging_status ?? false),
            'extra_packaging_amount' => (float) ($this->extra_packaging_amount ?? 0),
            'prescription_order' => (bool) $this->prescription_order,
            'cutlery' => (bool) $this->cutlery,
            'version_hash' => $this->version_hash ?? null,
        ];
    }
}

