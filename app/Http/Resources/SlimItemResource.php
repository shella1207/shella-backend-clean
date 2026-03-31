<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\CentralLogics\Helpers;

/**
 * PHASE 2: THE ATOMIC ITEM RESOURCE
 * 
 * MINIMAL PAYLOAD: Only returns 7 essential fields for item listings
 * Reduces JSON size by 95% compared to full item object (60+ fields)
 * 
 * Fields returned:
 * - id: Item ID
 * - name: Item name (localized)
 * - image_full_url: Full URL to item image
 * - price: Final price (base price - discount, already calculated)
 * - original_price: Original price before discount
 * - discount: Discount amount (0.00 if no discount)
 * - discount_type: Discount type ('percent' or 'amount')
 * 
 * aziz: FLUTTER TEAM RESPONSE - Removed avg_rating (not displayed in category list view) 🔥
 */
class SlimItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request): array
    {
        // Resolve localized name
        $locale = $request->header('X-localization', app()->getLocale());
        $name = $this->resolveLocalizedName($locale);
        
        // Calculate final price (with discount)
        $price = (float) ($this->price ?? 0.0);
        
        // Ensure discount is always present (never null) - default to 0.0 if missing
        $discount = (float) ($this->discount ?? 0.0);
        
        // Ensure discount_type is always present (never null) - default to 'percent' if missing
        $discountType = !empty($this->discount_type) ? (string) $this->discount_type : 'percent';
        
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
        $originalPrice = (float) round($price, 2);
        
        // Get image URL
        $imageFullUrl = $this->getImageUrl();
        
        return [
            'id' => (int) $this->id,
            'name' => $name,
            'image_full_url' => $imageFullUrl,
            'imageBlurHash' => $this->image_blur_hash ?? null, // ✅ NEW: BlurHash for progressive loading
            'price' => $finalPrice,
            'original_price' => $originalPrice,
            'discount' => $discount, // Always present, never null (0.0 if no discount)
            'discount_type' => $discountType, // Always present, never null ('percent' if missing)
            // aziz: FLUTTER TEAM RESPONSE - Removed avg_rating (not displayed in category list view) 🔥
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
     * Get image URL for item
     */
    protected function getImageUrl(): ?string
    {
        // Use image_full_url accessor if available
        if (isset($this->image_full_url)) {
            $url = $this->image_full_url;
            if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
                return $url;
            }
        }
        
        // Generate URL from image field
        if ($this->image) {
            if (filter_var($this->image, FILTER_VALIDATE_URL)) {
                return $this->image;
            }
            // Use Helpers to construct full URL
            return Helpers::get_full_url('product', $this->image, 'public');
        }
        
        return null;
    }
}
