<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\Store;

class SearchResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        // Detect resource type
        if ($this->resource instanceof Item) {
            return $this->formatItem($request);
        }
        
        if ($this->resource instanceof Store) {
            return $this->formatStore($request);
        }
        
        // Fallback for unknown types
        return parent::toArray($request);
    }
    
    /**
     * Format Item for search results
     */
    protected function formatItem(Request $request): array
    {
        // Resolve localized name
        $locale = $request->header('X-localization', app()->getLocale());
        $name = $this->resolveLocalizedName($locale);
        
        // Get image URL
        $imageUrl = $this->getImageUrl();
        
        // Get store name if available
        $storeName = null;
        if ($this->relationLoaded('store') && $this->store) {
            $storeName = $this->store->name ?? null;
        } elseif ($this->store_id) {
            // Lazy load store name if not loaded
            $store = \App\Models\Store::find($this->store_id);
            $storeName = $store->name ?? null;
        }
        
        return [
            'type' => 'item',
            'id' => $this->id,
            'name' => $name,
            'price' => (float) ($this->price ?? 0.0),
            'image_full_url' => $imageUrl,
            'avg_rating' => (float) ($this->avg_rating ?? 0.0),
            'rating_count' => (int) ($this->rating_count ?? 0),
            'store' => [
                'id' => $this->store_id ?? null,
                'name' => $storeName ?? '',
            ],
        ];
    }
    
    /**
     * Format Store for search results
     */
    protected function formatStore(Request $request): array
    {
        // Resolve localized name
        $locale = $request->header('X-localization', app()->getLocale());
        $name = $this->resolveStoreLocalizedName($locale);
        
        // Get logo URL
        $logoUrl = $this->getLogoUrl();
        
        // Get distance if available (from withOpen scope)
        $distance = $this->distance ?? null;
        
        return [
            'type' => 'store',
            'id' => $this->id,
            'name' => $name,
            'logo_full_url' => $logoUrl,
            'avg_rating' => (float) ($this->avg_rating ?? 0.0),
            'rating_count' => (int) ($this->rating_count ?? 0),
            'distance' => $distance ? round($distance, 2) : null,
        ];
    }
    
    /**
     * Resolve localized name for Item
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
     * Resolve localized name for Store
     */
    protected function resolveStoreLocalizedName(string $locale): string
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
        
        // Fallback to default name
        return $this->name ?? '';
    }
    
    /**
     * Get image URL for Item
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
    
    /**
     * Get logo URL for Store
     */
    protected function getLogoUrl(): ?string
    {
        // Use logo_full_url accessor if available
        if (isset($this->logo_full_url)) {
            return $this->logo_full_url;
        }
        
        // Generate URL from logo field
        if ($this->logo) {
            if (filter_var($this->logo, FILTER_VALIDATE_URL)) {
                return $this->logo;
            }
            return asset('storage/app/public/store/' . $this->logo);
        }
        
        return null;
    }
}

