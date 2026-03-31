<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;

class ItemSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // PRIMARY: Get response mode from header (default: 'standard')
        $mode = $request->header('X-Response-Mode', 'standard');
        
        // SECONDARY: Check for predefined field set
        $fieldSet = $request->get('fields');
        if ($fieldSet && in_array($fieldSet, ['summary', 'list_view'])) {
            return $this->getMinimalData($request);
        }
        
        // Build response based on MODE
        return match($mode) {
            'minimal' => $this->getMinimalData($request),
            'standard' => $this->getStandardData($request),
            default => $this->getStandardData($request),
        };
    }
    
    /**
     * Minimal mode: Only essential fields for list view
     * No variations, no add_ons, no translations array
     */
    protected function getMinimalData(Request $request): array
    {
        // Resolve localized name
        $locale = $request->header('X-localization', app()->getLocale());
        $name = $this->resolveLocalizedName($locale);
        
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
        
        // PHASE 3 FIX: Round prices to 2 decimals and cast to float
        $finalPrice = (float) round($finalPrice, 2);
        $price = (float) round($price, 2);
        
        // LAUNCH FIX: Return lightweight store object (not flattened, but minimal fields)
        $storeData = null;
        if ($this->relationLoaded('store') && $this->store) {
            $storeData = [
                'id' => $this->store->id ?? null,
                'name' => $this->store->name ?? '',
                'logo' => $this->store->logo ?? null,
            ];
        }
        
        return [
            'id' => $this->id,
            'name' => $name, // LAUNCH: Keep full name (no truncation)
            'price' => $finalPrice,
            'original_price' => $price,
            'discount' => (float) $discount,
            'discount_type' => $discountType,
            'image_full_url' => $this->getImageUrl(), // LAUNCH: Keep full URL (no truncation)
            'avg_rating' => (float) ($this->avg_rating ?? 0.0), // LAUNCH: Keep rating
            'rating_count' => (int) ($this->rating_count ?? 0), // LAUNCH: Keep rating count
            'in_stock' => (bool) (($this->stock ?? 0) > 0),
            'has_variations' => $this->hasVariations(),
            'has_add_ons' => $this->hasAddOns(),
            'store_id' => $this->resource ? (int) ($this->resource->getAttribute('store_id') ?? ($storeData['id'] ?? 0)) : ($storeData['id'] ?? 0), // aziz: FIX - Add store_id for Flutter compatibility 🔥
            'category_id' => $this->resource ? ($this->resource->getAttribute('category_id') ? (int) $this->resource->getAttribute('category_id') : null) : null, // aziz: FIX - Add category_id for Flutter compatibility 🔥
            'store' => $storeData, // LAUNCH: Lightweight store object (id, name, logo only)
        ];
    }
    
    /**
     * Standard mode: Minimal + some additional fields
     * Still no full variations/add_ons arrays
     */
    protected function getStandardData(Request $request): array
    {
        $minimal = $this->getMinimalData($request);
        
        // Resolve localized description
        $locale = $request->header('X-localization', app()->getLocale());
        $description = $this->resolveLocalizedDescription($locale);
        
        return array_merge($minimal, [
            'description' => $description,
            'slug' => $this->slug ?? null,
            'category' => $this->when($this->relationLoaded('category') && $this->category, function () {
                return [
                    'id' => $this->category->id ?? null,
                    'name' => $this->category->name ?? '',
                ];
            }),
            // aziz: category_id already included in minimal data, no need to add again 🔥
        ]);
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

