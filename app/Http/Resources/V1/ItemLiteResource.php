<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;

class ItemLiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request): array
    {
        // Resolve localized name and description
        $locale = $request->header('X-localization', app()->getLocale());
        $name = $this->resolveLocalizedName($locale);
        $description = $this->resolveLocalizedDescription($locale);
        
        // Calculate final price (with discount)
        $price = (float) ($this->price ?? 0.0);
        $discount = (float) ($this->discount ?? 0.0);
        $discountType = $this->discount_type ?? 'percent';
        
        $finalPrice = $price;
        if ($discount > 0) {
            if ($discountType === 'amount') {
                $finalPrice = max(0, $price - $discount);
            } else {
                $finalPrice = $price * (1 - ($discount / 100));
            }
        }
        
        // Round prices to 2 decimals
        $finalPrice = (float) round($finalPrice, 2);
        $price = (float) round($price, 2);
        
        // Get store data (flattened)
        $storeId = null;
        $storeName = null;
        if ($this->relationLoaded('store') && $this->store) {
            $storeId = $this->store->id ?? null;
            $storeName = $this->store->name ?? '';
        } elseif ($this->store_id) {
            $storeId = $this->store_id;
        }
        
        // Get image URL
        $imageFullUrl = $this->getImageUrl();
        
        return [
            'id' => (int) $this->id,
            'name' => $name,
            'description' => $description,
            'image_full_url' => $imageFullUrl,
            'price' => $finalPrice,
            'discount' => (float) $discount,
            'discount_type' => $discountType,
            'rating_count' => (int) ($this->rating_count ?? 0),
            'avg_rating' => (float) ($this->avg_rating ?? 0.0),
            'store_id' => $storeId ? (int) $storeId : null,
            'store_name' => $storeName,
            'module_id' => $this->module_id ? (int) $this->module_id : null,
            'has_variations' => $this->hasVariations(),
            'has_add_ons' => $this->hasAddOns(),
        ];
    }
    
    /**
     * Resolve localized name from translations
     */
    protected function resolveLocalizedName(string $locale): string
    {
        // If translations are loaded, find matching locale
        if ($this->relationLoaded('translations') && $this->translations) {
            $translation = $this->translations->firstWhere(function ($t) use ($locale) {
                return $t->locale === $locale && $t->key === 'name';
            });
            
            if ($translation) {
                return $translation->value;
            }
        }
        
        // Fallback to model's getTranslation method if available
        if (method_exists($this->resource, 'getTranslation')) {
            $translated = $this->resource->getTranslation('name', $locale);
            if ($translated) {
                return $translated;
            }
        }
        
        // Final fallback to default name
        return $this->name ?? '';
    }
    
    /**
     * Resolve localized description from translations
     */
    protected function resolveLocalizedDescription(string $locale): ?string
    {
        // If translations are loaded, find matching locale
        if ($this->relationLoaded('translations') && $this->translations) {
            $translation = $this->translations->firstWhere(function ($t) use ($locale) {
                return $t->locale === $locale && $t->key === 'description';
            });
            
            if ($translation) {
                return $translation->value;
            }
        }
        
        // Fallback to model's getTranslation method if available
        if (method_exists($this->resource, 'getTranslation')) {
            $translated = $this->resource->getTranslation('description', $locale);
            if ($translated) {
                return $translated;
            }
        }
        
        // Final fallback to default description
        return $this->description ?? null;
    }
    
    /**
     * Check if item has variations (without loading full array)
     */
    protected function hasVariations(): bool
    {
        // If variations relation is loaded, check count
        if ($this->relationLoaded('variations')) {
            return $this->variations && $this->variations->count() > 0;
        }
        
        // If variations are loaded as JSON, check if not empty
        if ($this->variations) {
            $variations = is_string($this->variations) 
                ? json_decode($this->variations, true) 
                : $this->variations;
            
            return !empty($variations);
        }
        
        // Fallback: check if variations column exists and is not empty
        if (isset($this->variations)) {
            $variations = is_string($this->variations) 
                ? json_decode($this->variations, true) 
                : $this->variations;
            
            return !empty($variations);
        }
        
        return false;
    }
    
    /**
     * Check if item has add_ons (without loading full array)
     */
    protected function hasAddOns(): bool
    {
        // If add_ons relation is loaded, check count
        if ($this->relationLoaded('add_ons')) {
            return $this->add_ons && $this->add_ons->count() > 0;
        }
        
        // If add_ons are stored as JSON array, check if not empty
        if (isset($this->add_ons)) {
            $addOns = is_string($this->add_ons) 
                ? json_decode($this->add_ons, true) 
                : $this->add_ons;
            
            return !empty($addOns) && is_array($addOns) && count($addOns) > 0;
        }
        
        return false;
    }
    
    /**
     * Get image URL for item
     */
    protected function getImageUrl(): ?string
    {
        // Use image_full_url accessor if available
        if (isset($this->image_full_url)) {
            return $this->image_full_url;
        }
        
        // Generate URL from image field
        if ($this->image) {
            if (filter_var($this->image, FILTER_VALIDATE_URL)) {
                return $this->image;
            }
            return asset('storage/app/public/product/' . $this->image);
        }
        
        return null;
    }
}
