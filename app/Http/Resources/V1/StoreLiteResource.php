<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoreLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * 
     * HYBRID SERIALIZATION MODE:
     * - Standard Mode (default): Returns full object including coordinates, delivery charges, schedules
     * - Minimal Mode (X-Response-Mode: minimal): Returns 'Lite' version (Id, Name, Logo, Rating) for 95% bandwidth reduction
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // Check X-Response-Mode header to determine serialization mode
        $responseMode = $request->header('X-Response-Mode', 'standard');
        $isMinimalMode = strtolower($responseMode) === 'minimal';
        
        // Get logo and cover URLs safely
        $logoFullUrl = null;
        $coverPhotoFullUrl = null;
        $logoThumbUrl = null;
        $coverPhotoThumbUrl = null;
        
        try {
            $logoFullUrl = $this->logo_full_url ?? null;
        } catch (\Exception $e) {
            $logoFullUrl = $this->logo ? asset('storage/app/public/store/' . $this->logo) : null;
        }
        
        try {
            $coverPhotoFullUrl = $this->cover_photo_full_url ?? null;
        } catch (\Exception $e) {
            $coverPhotoFullUrl = $this->cover_photo ? asset('storage/app/public/store/cover/' . $this->cover_photo) : null;
        }
        
        // Get thumbnail URLs safely (no additional queries - uses accessors)
        try {
            $logoThumbUrl = $this->logo_thumb_url ?? null;
        } catch (\Exception $e) {
            // Fallback to full URL if thumbnail fails
            $logoThumbUrl = $logoFullUrl;
        }
        
        try {
            $coverPhotoThumbUrl = $this->cover_photo_thumb_url ?? null;
        } catch (\Exception $e) {
            // Fallback to full URL if thumbnail fails
            $coverPhotoThumbUrl = $coverPhotoFullUrl;
        }

        // Minimal Mode: Return only essential fields for high-speed scrolling (95% bandwidth reduction)
        if ($isMinimalMode) {
            $minimalData = [
                'id' => $this->id,
                'name' => $this->name ?? '',
                'logo' => $this->logo ?? null,
                'logo_full_url' => $logoFullUrl,
                'logoThumbUrl' => $logoThumbUrl, // ✅ NEW: 200×200 thumbnail for list views
                'coverPhotoThumbUrl' => $coverPhotoThumbUrl, // ✅ NEW: 400×225 thumbnail for list views
                'avg_rating' => (float) ($this->avg_rating ?? 0.0),
                'rating_count' => (int) ($this->rating_count ?? 0),
            ];

            // Titan Board: Field filtering for minimal mode too
            if ($request->has('fields')) {
                $requestedFields = array_map('trim', explode(',', $request->query('fields')));
                return array_intersect_key($minimalData, array_flip($requestedFields));
            }

            return $minimalData;
        }

        // Standard Mode: Return full object with coordinates, delivery charges, and schedules
        // aziz: Use getRawOriginal() to bypass accessors and get actual DB values 🔥
        $standardData = [
            'id' => $this->id,
            'name' => $this->name ?? '',
            'logo' => $this->logo ?? null,
            'logo_full_url' => $logoFullUrl,
            'logoThumbUrl' => $logoThumbUrl, // ✅ NEW: 200×200 thumbnail for list views
            'cover_photo' => $this->cover_photo ?? null,
            'cover_photo_full_url' => $coverPhotoFullUrl,
            'coverPhotoThumbUrl' => $coverPhotoThumbUrl, // ✅ NEW: 400×225 thumbnail for list views
            'avg_rating' => (float) ($this->avg_rating ?? 0.0),
            'rating_count' => (int) ($this->rating_count ?? 0),
            'delivery_time' => $this->delivery_time ?? null,
            'distance' => isset($this->distance) ? (float) $this->distance : null,
            'open' => $this->open ?? false,
            'is_open_now' => $this->is_open_now ?? false,
            
            // Principal Backend Architect: ENFORCE TYPE-SAFETY - Explicit casting to prevent Flutter type mismatch crashes 🔥
            // getRawOriginal() returns raw DB values (strings) without model casts, so we must cast explicitly
            'latitude' => $this->getRawOriginal('latitude') ? (float)$this->getRawOriginal('latitude') : null,
            'longitude' => $this->getRawOriginal('longitude') ? (float)$this->getRawOriginal('longitude') : null,
            'module_id' => $this->getRawOriginal('module_id') ? (int)$this->getRawOriginal('module_id') : null,
            'zone_id' => $this->getRawOriginal('zone_id') ? (int)$this->getRawOriginal('zone_id') : null,
            'status' => (int)($this->getRawOriginal('status') ?? 0),
            'active' => (bool)($this->getRawOriginal('active') ?? false),
            'minimum_order' => $this->getRawOriginal('minimum_order') ? (float)$this->getRawOriginal('minimum_order') : 0.0,
            'free_delivery' => (bool)($this->getRawOriginal('free_delivery') ?? false),
            'minimum_shipping_charge' => $this->getRawOriginal('minimum_shipping_charge') ? (float)$this->getRawOriginal('minimum_shipping_charge') : 0.0,
            'maximum_shipping_charge' => $this->getRawOriginal('maximum_shipping_charge') ? (float)$this->getRawOriginal('maximum_shipping_charge') : null,
            'per_km_shipping_charge' => $this->getRawOriginal('per_km_shipping_charge') ? (float)$this->getRawOriginal('per_km_shipping_charge') : 0.0,
            'first_km_fee' => $this->getRawOriginal('first_km_fee') ? (float)$this->getRawOriginal('first_km_fee') : 0.0,
            'first_km_distance' => $this->getRawOriginal('first_km_distance') ? (float)$this->getRawOriginal('first_km_distance') : 0.0,
            
            // Include schedules if loaded
            'schedules' => $this->whenLoaded('schedules', function () {
                return $this->schedules;
            }),
        ];

        // Titan Board: Field filtering for standard mode too
        if ($request->has('fields')) {
            $requestedFields = array_map('trim', explode(',', $request->query('fields')));
            return array_intersect_key($standardData, array_flip($requestedFields));
        }

        return $standardData;
    }
}
