<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class OrderLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * 
     * Returns ONLY fields needed for order list view (minimal response):
     * - Root order fields: id, order_type, order_status, payment_status, created_at, details_count
     * - Store object (for non-parcel orders): id, name, logo_full_url
     * - Parcel category object (for parcel orders): id, image_full_url
     * - Delivery address: contact_person_number only
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        // Helper to convert timestamp to ISO string
        $toISO = function($timestamp) {
            if (!$timestamp) return null;
            if ($timestamp instanceof \Carbon\Carbon) {
                return $timestamp->toISOString();
            }
            try {
                return Carbon::parse($timestamp)->toISOString();
            } catch (\Exception $e) {
                return null;
            }
        };

        // Helper to sanitize UTF-8 strings
        $sanitizeUtf8 = function($value) {
            if (is_string($value)) {
                return @iconv('UTF-8', 'UTF-8//IGNORE', $value) ?: mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            }
            return $value;
        };

        // Parse delivery_address JSON to extract contact_person_number
        $deliveryAddress = null;
        $contactPersonNumber = null;
        if ($this->delivery_address) {
            try {
                $deliveryAddress = is_string($this->delivery_address) 
                    ? json_decode($this->delivery_address, true) 
                    : $this->delivery_address;
                $contactPersonNumber = $deliveryAddress['contact_person_number'] ?? null;
            } catch (\Exception $e) {
                // If parsing fails, leave as null
            }
        }

        // Determine order type (default to 'delivery' if not set)
        $orderType = $this->order_type ?? 'delivery';
        $isParcel = $orderType === 'parcel';

        // Get store logo URL (for non-parcel orders)
        $storeLogoUrl = null;
        if (!$isParcel && $this->relationLoaded('store') && $this->store) {
            try {
                $storeLogoUrl = $this->store->logo_full_url ?? null;
            } catch (\Exception $e) {
                $storeLogoUrl = $this->store->logo 
                    ? asset('storage/app/public/store/' . $this->store->logo) 
                    : null;
            }
        }

        // Get parcel category image URL (for parcel orders)
        $parcelCategoryImageUrl = null;
        if ($isParcel && $this->relationLoaded('parcel_category') && $this->parcel_category) {
            try {
                $parcelCategoryImageUrl = $this->parcel_category->image_full_url ?? null;
            } catch (\Exception $e) {
                // If image_full_url not available, leave as null
            }
        }

        $result = [
            // Root order fields (REQUIRED)
            'id' => $this->id,
            'order_type' => $sanitizeUtf8($orderType),
            'order_status' => $sanitizeUtf8($this->order_status ?? ''),
            'payment_status' => $sanitizeUtf8($this->payment_status ?? 'unpaid'),
            'created_at' => $toISO($this->created_at),
            'details_count' => (int) ($this->details_count ?? 0),
            
            // Store object (for non-parcel orders only)
            'store' => $this->when(!$isParcel && $this->relationLoaded('store') && $this->store, function () use ($storeLogoUrl, $sanitizeUtf8) {
                return [
                    'id' => $this->store->id ?? null,
                    'name' => $sanitizeUtf8($this->store->name ?? ''),
                    'logo_full_url' => $storeLogoUrl,
                ];
            }),
            
            // Parcel category object (for parcel orders only)
            'parcel_category' => $this->when($isParcel && $this->relationLoaded('parcel_category') && $this->parcel_category, function () use ($parcelCategoryImageUrl) {
                return [
                    'id' => $this->parcel_category->id ?? null,
                    'image_full_url' => $parcelCategoryImageUrl,
                ];
            }),
            
            // Delivery address (contact_person_number only)
            'delivery_address' => $this->when($contactPersonNumber !== null, function () use ($contactPersonNumber, $sanitizeUtf8) {
                return [
                    'contact_person_number' => $sanitizeUtf8($contactPersonNumber),
                ];
            }),
        ];
        
        return $result;
    }
}
