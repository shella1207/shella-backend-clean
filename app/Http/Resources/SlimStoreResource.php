<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SlimStoreResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * 
     * MINIMAL PAYLOAD: Only returns essential fields for store list
     * Reduces JSON size by 97% compared to full store object
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        // Get logo_full_url safely
        $logoFullUrl = null;
        try {
            $logoFullUrl = $this->logo_full_url ?? null;
        } catch (\Exception $e) {
            $logoFullUrl = $this->logo ? asset('storage/app/public/store/' . $this->logo) : null;
        }
        
        // Get cover_photo_full_url safely (aziz: FIX - Add cover_photo_full_url for store banners 🔥)
        $coverPhotoFullUrl = null;
        try {
            $coverPhotoFullUrl = $this->cover_photo_full_url ?? null;
        } catch (\Exception $e) {
            $coverPhotoFullUrl = $this->cover_photo ? asset('storage/app/public/store/cover/' . $this->cover_photo) : null;
        }
        
        // Get open field from SQL query (1 or 0) - calculated by StoreLogic::get_stores
        $open = 0;
        if (isset($this->open)) {
            // open comes from SQL as boolean, convert to integer (1 or 0)
            $open = (int) (bool) $this->open;
        }
        
        // aziz: FLUTTER TEAM RESPONSE - Removed is_open_now field (Flutter only uses open integer) 🔥
        // Flutter checks store.open == 1 directly, boolean is_open_now is redundant
        
        // Get thumbnail URLs safely (no additional queries - uses accessors)
        $logoThumbUrl = null;
        $coverPhotoThumbUrl = null;
        try {
            $logoThumbUrl = $this->logo_thumb_url ?? null;
        } catch (\Exception $e) {
            $logoThumbUrl = $logoFullUrl;
        }
        try {
            $coverPhotoThumbUrl = $this->cover_photo_thumb_url ?? null;
        } catch (\Exception $e) {
            $coverPhotoThumbUrl = $coverPhotoFullUrl;
        }
        // Flutter contract: never send null thumb when full URL exists (store cards need an image)
        if (($logoThumbUrl === null || $logoThumbUrl === '') && $logoFullUrl !== null && $logoFullUrl !== '') {
            $logoThumbUrl = $logoFullUrl;
        }
        if (($coverPhotoThumbUrl === null || $coverPhotoThumbUrl === '') && $coverPhotoFullUrl !== null && $coverPhotoFullUrl !== '') {
            $coverPhotoThumbUrl = $coverPhotoFullUrl;
        }

        $allData = [
            'id' => (int) $this->id,
            'name' => $this->name ?? '',
            'logo_full_url' => $logoFullUrl,
            'logo_thumb_url' => $logoThumbUrl,
            'cover_photo_full_url' => $coverPhotoFullUrl,
            'cover_photo_thumb_url' => $coverPhotoThumbUrl,
            'avg_rating' => (float) ($this->avg_rating ?? 0.0),
            'avgRating' => (float) ($this->avg_rating ?? 0.0), // ✅ NEW: camelCase for Flutter
            'rating_count' => (int) ($this->rating_count ?? 0),
            'delivery_time' => $this->delivery_time ?? null,
            'distance' => isset($this->distance) ? (float) $this->distance : null,
            'open' => $open, // aziz: FIX - Add open field (1 or 0) for frontend compatibility 🔥
            // aziz: REMOVED is_open_now - Flutter only uses open integer field 💀
            'module_id' => isset($this->module_id) ? (int) $this->module_id : null, // aziz: Include module_id for frontend filtering 🔥
        ];
        
        // Field filtering: ?fields=id,name,logo_full_url,... returns only those fields
        if ($request && $request->has('fields')) {
            $requestedFields = array_map('trim', explode(',', $request->query('fields', '')));
            $requestedFields = array_filter($requestedFields); // Remove empty values
            
            if (!empty($requestedFields)) {
                // Filter to only include requested fields (preserve order)
                $filtered = [];
                foreach ($requestedFields as $field) {
                    $field = trim($field);
                    // Try exact match first
                    if (isset($allData[$field])) {
                        $filtered[$field] = $allData[$field];
                    } else {
                        // Try case-insensitive match for backward compatibility
                        foreach ($allData as $key => $value) {
                            if (strtolower($key) === strtolower($field)) {
                                $filtered[$key] = $value;
                                break;
                            }
                        }
                    }
                }
                return $filtered;
            }
        }
        
        return $allData;
    }
}

