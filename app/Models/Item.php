<?php

namespace App\Models;

use App\Scopes\ZoneScope;
use App\Scopes\StoreScope;
use Illuminate\Support\Str;
use App\Traits\ReportFilter;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\TaxClass;
use App\Models\ProfitClass;
use App\Services\CategoryCountService;

class Item extends Model
{
    use HasFactory , ReportFilter;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'description',
        'image',
        'image_blur_hash',
        'images',
        'category_id',
        'store_id',
        'price',
        'cost',
        'discount',
        'discount_type',
        'tax',
        'tax_cal',
        'tax_class_id',
        'profit_class_id',
        'p_margin',
        'status',
        'is_approved',
        'stock',
        'unit_id',
        'veg',
        'organic',
        'recommended',
        'maximum_cart_quantity',
        'set_menu',
        'avg_rating',
        'reviews_count',
        'rating_count',
        'order_count',
        'module_id',
        'item_site_id',
        'is_halal',
        'dietary',
        'available_days',
        'cat_exclude',
        'store_exclude',
        'min_price',
        'max_price',
    ];
    protected $casts = [
        'tax_class_id' => 'integer',
        'profit_class_id' => 'integer',
        'tax_cal'=> 'string', // Tax Calculation: "default", "on_p_margin", "on_total_price", "both"
        'cat_exclude' => 'boolean',
        'store_exclude' => 'boolean',
        'tax' => 'float',
        'cost'=>'float',
        'p_margin' => 'float',
        'price' => 'float',
        'status' => 'integer',
        'discount' => 'float',
        'avg_rating' => 'float',
        'set_menu' => 'integer',
        'category_id' => 'integer',
        'store_id' => 'integer',
        'reviews_count' => 'integer',
        'recommended' => 'integer',
        'maximum_cart_quantity' => 'integer',
        'organic' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'veg'=>'integer',
        'images'=>'array',
        'module_id'=>'integer',
        'item_site_id' => 'string',
        'is_approved'=>'integer',
        'stock'=>'integer',
        "min_price" => 'float',
        "max_price" => 'float',
        'order_count'=>'integer',
        'rating_count'=>'integer',
        'unit_id'=>'integer',
        'is_halal'=>'integer',
        'dietary' => 'array',
        'available_days' => 'array',
    ];

    protected $appends = ['unit_type','image_full_url','images_full_url','discounted_price','original_price','has_variations'];


    public function brand(){
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Get original price (before discount)
     * This is set by product_data_formatting helper
     * If not set, return the base price from database
     */
    public function getOriginalPriceAttribute()
    {
        // If original_price was set by product_data_formatting, return it
        if (isset($this->attributes['original_price'])) {
            return $this->attributes['original_price'];
        }
        
        // Otherwise return the database price (base price before discount)
        return $this->attributes['price'] ?? $this->price;
    }

    /**
     * Calculate discounted price based on discount type
     * Handles both discounted and non-discounted items seamlessly
     */
    public function getDiscountedPriceAttribute()
    {
        // If no discount, return original price
        if (!$this->discount || $this->discount <= 0) {
            return $this->price;  // ✅ No discount = same as original price
        }

        // Calculate discount based on type
        if ($this->discount_type === 'percent') {
            return $this->price - (($this->discount / 100) * $this->price);
        } elseif ($this->discount_type === 'amount') {
            return $this->price - $this->discount;
        }

        // Fallback to original price
        return $this->price;
    }

    /**
     * Check if item has variations (either legacy variations or food_variations)
     * aziz: Smart-routing flag for Flutter UI to decide Simple vs Complex detail page 🔥
     * 
     * @return bool TRUE if variations_count > 0 OR food_variations_count > 0
     */
    public function getHasVariationsAttribute(): bool
    {
        // Check legacy variations (stored as JSON string)
        $variations = $this->attributes['variations'] ?? null;
        if ($variations) {
            // Handle both JSON string and already-decoded array - prevent json_decode on array error
            if (is_string($variations)) {
                $decoded = json_decode($variations, true);
            } elseif (is_array($variations)) {
                $decoded = $variations;
            } else {
                $decoded = null;
            }
            if (is_array($decoded) && count($decoded) > 0) {
                return true;
            }
        }

        // Check food_variations (stored as JSON string, but may be array in some contexts)
        $foodVariations = $this->attributes['food_variations'] ?? null;
        if ($foodVariations) {
            // Handle both JSON string and already-decoded array - prevent json_decode on array error
            if (is_string($foodVariations)) {
                $decoded = json_decode($foodVariations, true);
            } elseif (is_array($foodVariations)) {
                $decoded = $foodVariations;
            } else {
                $decoded = null;
            }
            if (is_array($decoded) && count($decoded) > 0) {
                return true;
            }
        }

        return false;
    }

    public function getTax(){
        // bruh if item has custom tax, use it - aziz
        if($this->tax_cal != 'default'){
            return $this->tax;
        }else{
            // Check if item has a tax class assigned
            if($this->tax_class){
                if($this->tax_class->tax_cal != 'default'){
                    return $this->tax_class->tax;
                }else{
                    return $this->tax_class->store?->tax;
                }
            }
            // CRITICAL: fallback to item's store tax when no tax_class (was returning NULL before, causing 0 tax bug)
            return $this->store?->tax;
        }
    }

    public function getTaxCal(){
        // check if item has custom tax calculation method - aziz
        if($this->tax_cal != 'default'){
            if($this->tax_cal == 'on_total_price'){return "On Total Price";}
            elseif ($this->tax_cal == "on_p_margin") {return "On Profit Margin";}
            elseif ($this->tax_cal == "both") {return "Both";}
        }else{
            // Check if item has a tax class assigned
            if($this->tax_class){
                if($this->tax_class->tax_cal != 'default'){
                    if($this->tax_class->tax_cal == 'on_total_price'){return "On Total Price";}
                    elseif ($this->tax_class->tax_cal == "on_p_margin") {return "On Profit Margin";}
                    elseif ($this->tax_class->tax_cal == "both") {return "Both";}
                }else{
                    if($this->tax_class?->store?->tax_cal == 'on_total_price'){return "On Total Price";}
                    elseif ($this->tax_class?->store?->tax_cal == "on_p_margin") {return "On Profit Margin";}
                    elseif ($this->tax_class?->store?->tax_cal == "both") {return "Both";}
                }
            }else{
                // CRITICAL: fallback to item's store tax calculation when no tax_class (fixes NULL return bug)
                if($this->store?->tax_cal == 'on_total_price'){return "On Total Price";}
                elseif ($this->store?->tax_cal == "on_p_margin") {return "On Profit Margin";}
                elseif ($this->store?->tax_cal == "both") {return "Both";}
            }
        }
    }

    public function getTaxDefault(){
        if($this->tax_cal != 'default'){
            return "Self";
        }
        else{
            if($this->tax_class?->tax_cal != 'default'){
                return "Tax Class Default";
            }else{
                return "Store Default";
            }
            // if($this->category->position == 0){
                // if($this->category->tax_cal != 'default'){
                //     return "Category Default";
                // }else{
                //     return "Store Default";
                // }
            // }
            // else{
            //     if($this->category->parent->tax_cal != 'default'){
            //         return "Category Default";
            //     }else{
            //         return "Store Default";

            //     }
            // }
        }
    }

    public function offers()
    {
        return $this->belongsToMany(Offer::class);
    }

    public function tax_class(){
        return $this->belongsTo(TaxClass::class, 'tax_class_id');
    }

    public function profit_class(){
        return $this->belongsTo(ProfitClass::class, 'profit_class_id');
    }

    public function scopeRecommended($query)
    {
        return $query->where('recommended',1);
    }

    public function carts()
    {
        return $this->morphMany(Cart::class, 'item');
    }

    public function temp_product()
    {
        return $this->hasOne(TempProduct::class,'item_id')->with('translations');
    }

    public function scopeDiscounted($query)
    {
        return $query->where('discount','>',0);
    }

    public function translations()
    {
        return $this->morphMany(Translation::class, 'translationable');
    }

    public function scopeModule($query, $module_id)
    {
        return $query->where('module_id', $module_id);
    }

    // public function scopeActive($query)
    // {
    //     return $query->where('status', 1)->where('is_approved',1)->whereHas('store', function($query){
    //         return $query->where('status', 1);
    //     });
    // }


    public function scopeActive($query)
    {
        return $query->where('status', 1)->where('is_approved',1)
        ->whereHas('store', function($query) {
            $query->where('status', 1)
                    ->where(function($query) {
                        $query->where('store_business_model', 'commission')
                                ->orWhereHas('store_sub', function($query) {
                                    $query->where(function($query) {
                                        $query->where('max_order', 'unlimited')->orWhere('max_order', '>', 0);
                                    });
                                });
                    });
            });
    }
    public function scopePopular($query)
    {
        return $query->orderBy('order_count', 'desc');
    }
    public function scopeApproved($query)
    {
        return $query->where('is_approved',1 );
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function whislists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class,'unit_id');
    }

    public function module()
    {
        return $this->belongsTo(Module::class,'module_id');
    }

    // public function scopeHasRunningFlashSale($query)
    // {
    //     return $query->whereHas('flashSaleItems', function ($query) {
    //         $query->whereHas('flashSale', function ($query) {
    //             $query->Running();
    //         });
    //     });
    // }

    public function flashSaleItems()
    {
        return $this->hasMany(FlashSaleItem::class);
    }

    public function getUnitTypeAttribute()
    {
        return $this->unit?$this->unit->unit:null;
    }

    public function getNameAttribute($value){
        if (count($this->translations) > 0) {
            foreach ($this->translations as $translation) {
                if ($translation['key'] == 'name') {
                    return $translation['value'];
                }
            }
        }

        return $value;
    }

    public function getDescriptionAttribute($value){
        if (count($this->translations) > 0) {
            foreach ($this->translations as $translation) {
                if ($translation['key'] == 'description') {
                    return $translation['value'];
                }
            }
        }

        return $value;
    }
    public function getImageFullUrlAttribute() {
        $value = $this->image;
        
        if ($value && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://'))) {
            $parsed = parse_url($value);
            $host = $parsed['host'] ?? '';
            $allowedHosts = array_filter(array_map('strtolower', [
                parse_url(config('app.url'), PHP_URL_HOST),
                parse_url(env('CDN_URL'), PHP_URL_HOST),
                parse_url(env('AWS_URL'), PHP_URL_HOST),
                'shellafood.com',
                'www.shellafood.com',
            ]));
            $isOurDomain = $host && in_array(strtolower($host), $allowedHosts, true);
            if (!$isOurDomain) {
                return Helpers::get_full_url('product', '', 'public');
            }
            $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
            return Helpers::get_optimized_image_url($value, 'product_main', null, ['width' => 800, 'height' => 800], $version);
        }
        
        // aziz: Get base URL from get_full_url 💀
        $baseUrl = null;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'image') {
                    $baseUrl = Helpers::get_full_url('product', $value, $storage['value']);
                    break;
                }
            }
        }
        
        if ($baseUrl === null) {
            $baseUrl = Helpers::get_full_url('product', $value, 'public');
        }
        
        // Principal Backend Architect: Apply Cloudflare transformation with max 800×800px for consistency 🔥
        // Use updated_at timestamp for static asset hashing (ensures consistent URLs between List and Detail APIs)
        // Fallback to '1' if updated_at is missing to prevent URL entropy
        $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
        return Helpers::get_optimized_image_url($baseUrl, 'product_main', null, ['width' => 800, 'height' => 800], $version);
    }

    public function getImagesFullUrlAttribute()
    {
        $images = [];

        // Aziz - FIX: Handle case where json_decode returns a string instead of array 🔥
        // When images is a JSON string like "some string", json_decode returns a string, not an array
        $decodedValue = null;
        if (is_array($this->images)) {
            $decodedValue = $this->images;
        } elseif ($this->images && is_string($this->images) && $this->isValidJson($this->images)) {
            $decodedValue = json_decode($this->images, true);
        }
        
        // Ensure $value is always an array - if json_decode returned a string/null, use empty array
        $value = is_array($decodedValue) ? $decodedValue : [];

        if ($value && is_array($value)) {
            foreach ($value as $item) {
                // تحويل إلى مصفوفة موحدة
                if (is_array($item)) {
                    $img = $item['img'] ?? null;
                    $storage = $item['storage'] ?? 'public';
                } elseif (is_object($item) && get_class($item) === 'stdClass') {
                    $arrayItem = json_decode(json_encode($item), true);
                    $img = $arrayItem['img'] ?? null;
                    $storage = $arrayItem['storage'] ?? 'public';
                } else {
                    $img = $item;
                    $storage = 'public';
                }

                // إذا التخزين 'url' نعيد الرابط كما هو
                if ($img) {
                    if ($storage === 'url') {
                        $images[] = $img;
                    } else {
                        $images[] = Helpers::get_full_url('product', $img, $storage);
                    }
                }
            }
        }

        return $images;
    }

    // public function getImagesFullUrlAttribute(){
    //     $images = [];
    //     $value = is_array($this->images)
    //         ? $this->images
    //         : ($this->images && is_string($this->images) && $this->isValidJson($this->images)
    //             ? json_decode($this->images, true)
    //             : []);
    //     if ($value){
    //         foreach ($value as $item){
    //             $item = is_array($item)?$item:(is_object($item) && get_class($item) == 'stdClass' ? json_decode(json_encode($item), true):['img' => $item, 'storage' => 'public']);
    //             $images[] = Helpers::get_full_url('product',$item['img'],$item['storage']);
    //         }
    //     }

    //     return $images;
    // }

    private function isValidJson($string)
    {
        json_decode($string);
        return (json_last_error() === JSON_ERROR_NONE);
    }


    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function pharmacy_item_details()
    {
        return $this->hasOne(PharmacyItemDetails::class, 'item_id');
    }
    public function ecommerce_item_details()
    {
        return $this->hasOne(EcommerceItemDetails::class, 'item_id');
    }

    public function orders()
    {
        return $this->hasMany(OrderDetail::class);
    }

    protected static function booted()
    {
        if(auth('vendor')->check() || auth('vendor_employee')->check())
        {
            static::addGlobalScope(new StoreScope);
        }

        static::addGlobalScope(new ZoneScope);
        static::addGlobalScope('storage', function ($builder) {
            $builder->with('storage');
        });

        static::addGlobalScope('translate', function (Builder $builder) {
            $builder->with(['translations' => function($query){
                return $query->where('locale', app()->getLocale());
            }]);
        });
    }


    public function scopeType($query, $type)
    {
        if($type == 'veg')
        {
            return $query->where('veg', true);
        }
        else if($type == 'non_veg')
        {
            return $query->where('veg', false);
        }
        return $query;
    }

    public function scopeAvailable($query,$time)
    {
        $query->where(function($q)use($time){
            $q->where('available_time_starts','<=',$time)->where('available_time_ends','>=',$time);
        });
    }

    /**
     * Check if item is available now (based on time and day)
     * aziz: Real-time availability check 🔥
     */
    public function isAvailableNow(): bool
    {
        $now = now();
        $currentTime = $now->format('H:i:s');
        $currentDay = strtolower($now->format('l')); // e.g., "monday"

        // Check if item has available days restriction
        $availableDays = $this->available_days ?? [];
        if (!empty($availableDays) && !in_array($currentDay, $availableDays)) {
            return false;
        }

        // Check if item has time restrictions
        if ($this->available_time_starts && $this->available_time_ends) {
            $startTime = $this->available_time_starts;
            $endTime = $this->available_time_ends;
            
            // Handle time format (could be H:i or H:i:s)
            if (strlen($startTime) == 5) {
                $startTime .= ':00';
            }
            if (strlen($endTime) == 5) {
                $endTime .= ':00';
            }

            if ($currentTime < $startTime || $currentTime > $endTime) {
                return false;
            }
        }

        // Check stock if stock tracking is enabled
        if ($this->stock !== null && $this->stock <= 0) {
            return false;
        }

        return true;
    }

    /**
     * Get next available time for the item
     * aziz: Calculate when item will be available next 🔥
     */
    public function getNextAvailableTime(): ?string
    {
        $now = now();
        $currentDay = strtolower($now->format('l'));
        $currentTime = $now->format('H:i:s');

        $availableDays = $this->available_days ?? ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        
        // If no days restriction or current day is available, check time
        if (empty($this->available_days) || in_array($currentDay, $availableDays)) {
            if ($this->available_time_starts && $currentTime < $this->available_time_starts) {
                // Item will be available later today
                return $now->format('Y-m-d') . ' ' . $this->available_time_starts . ':00';
            } elseif ($this->available_time_starts && $currentTime > $this->available_time_ends) {
                // Item was available today but is now past closing time
                // Find next available day
                $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                $currentDayIndex = array_search($currentDay, $days);
                
                for ($i = 1; $i <= 7; $i++) {
                    $nextDayIndex = ($currentDayIndex + $i) % 7;
                    $nextDay = $days[$nextDayIndex];
                    
                    if (in_array($nextDay, $availableDays)) {
                        $nextDate = $now->copy()->addDays($i);
                        return $nextDate->format('Y-m-d') . ' ' . $this->available_time_starts . ':00';
                    }
                }
            }
        } else {
            // Current day is not available, find next available day
            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            $currentDayIndex = array_search($currentDay, $days);
            
            for ($i = 1; $i <= 7; $i++) {
                $nextDayIndex = ($currentDayIndex + $i) % 7;
                $nextDay = $days[$nextDayIndex];
                
                if (in_array($nextDay, $availableDays)) {
                    $nextDate = $now->copy()->addDays($i);
                    $startTime = $this->available_time_starts ?? '00:00:00';
                    return $nextDate->format('Y-m-d') . ' ' . $startTime . ':00';
                }
            }
        }

        return null;
    }

    /**
     * Get unavailable until timestamp
     * aziz: Calculate when item becomes unavailable until 🔥
     */
    public function getUnavailableUntil(): ?string
    {
        if ($this->isAvailableNow()) {
            // Item is available now, check when it becomes unavailable
            if ($this->available_time_ends) {
                $now = now();
                $currentTime = $now->format('H:i:s');
                $endTime = $this->available_time_ends;
                
                if (strlen($endTime) == 5) {
                    $endTime .= ':00';
                }

                if ($currentTime < $endTime) {
                    return $now->format('Y-m-d') . ' ' . $endTime;
                }
            }
            return null;
        } else {
            return $this->getNextAvailableTime();
        }
    }

    /**
     * Check if item is available (checks stock, schedule, available_days)
     * aziz: Check item availability considering all factors 🔥
     */
    public function isAvailable(): bool
    {
        // Check stock if stock tracking is enabled
        if ($this->stock !== null && $this->stock <= 0) {
            return false;
        }

        // Check schedule and days
        return $this->isAvailableNow();
    }

    /**
     * Get stock status (in_stock, low_stock, out_of_stock)
     * aziz: Calculate stock status 🔥
     */
    public function getStockStatus(): string
    {
        // If stock tracking is disabled, return in_stock
        if ($this->stock === null) {
            return 'in_stock';
        }

        if ($this->stock <= 0) {
            return 'out_of_stock';
        } elseif ($this->stock <= 5) {
            // Low stock threshold (configurable, default 5)
            return 'low_stock';
        } else {
            return 'in_stock';
        }
    }

    /**
     * Get availability object for API response (with caching)
     * aziz: Format availability data for API with caching 🔥
     */
    public function getAvailabilityAttribute(): array
    {
        $itemId = $this->id;
        $cacheKey = "item_availability_{$itemId}";

        // Cache for 30 seconds (real-time availability updates)
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addSeconds(30), function () {
            $availableDays = $this->available_days ?? ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            
            // Convert numeric days to day names if needed
            if (!empty($availableDays) && is_numeric($availableDays[0] ?? null)) {
                $dayMap = [1 => 'monday', 2 => 'tuesday', 3 => 'wednesday', 4 => 'thursday', 5 => 'friday', 6 => 'saturday', 0 => 'sunday'];
                $availableDays = array_map(function($day) use ($dayMap) {
                    return $dayMap[$day] ?? 'monday';
                }, $availableDays);
            }

            $isAvailableNow = $this->isAvailableNow();
            $stockStatus = $this->getStockStatus();
            $unavailableUntil = $this->getUnavailableUntil();
            $nextAvailableTime = $this->getNextAvailableTime();

            // Determine reason if unavailable
            $reason = null;
            if (!$isAvailableNow) {
                if ($this->stock !== null && $this->stock <= 0) {
                    $reason = 'out_of_stock';
                } elseif (!$this->isAvailableNow()) {
                    $reason = 'outside_available_hours';
                }
            }

            // Estimated preparation time (default, could be based on store)
            $estimatedPreparationTime = '15 min'; // Default

            return [
                'is_available' => $this->isAvailable(),
                'is_available_now' => $isAvailableNow,
                'available_quantity' => $this->stock ?? null,
                'stock_status' => $stockStatus,
                'estimated_preparation_time' => $estimatedPreparationTime,
                'unavailable_until' => $unavailableUntil,
                'reason' => $reason,
                'available_time_starts' => $this->available_time_starts ? ($this->available_time_starts . (strlen($this->available_time_starts) == 5 ? ':00' : '')) : null,
                'available_time_ends' => $this->available_time_ends ? ($this->available_time_ends . (strlen($this->available_time_ends) == 5 ? ':00' : '')) : null,
                'available_days' => $availableDays,
                'next_available_time' => $nextAvailableTime,
                'seasonal' => false,
                'season_start' => null,
                'season_end' => null,
            ];
        });
    }

    /**
     * Get nutrition information as structured object for API response
     * aziz: Format nutrition data as structured object 🔥
     */
    public function getNutritionAttribute(): array
    {
        // Try to get nutrition from ItemNutritionValue first (structured data)
        $nutritionValue = $this->itemNutritionValue;
        
        if ($nutritionValue) {
            return [
                'calories' => $nutritionValue->calories ?? 0,
                'protein' => $nutritionValue->protein ?? null,
                'carbs' => $nutritionValue->carbs ?? null,
                'fat' => $nutritionValue->fat ?? null,
                'fiber' => $nutritionValue->fiber ?? null,
                // aziz: All the new nutrition fields from API 🔥
                'sodium' => $nutritionValue->sodium ?? null,
                'total_sugars' => $nutritionValue->total_sugars ?? null,
                'added_sugars' => $nutritionValue->added_sugars ?? null,
                'saturated_fat' => $nutritionValue->saturated_fat ?? null,
                'trans_fat' => $nutritionValue->trans_fat ?? null,
                'cholesterol' => $nutritionValue->cholesterol ?? null,
                'salt' => $nutritionValue->salt ?? null,
                // aziz: Keep these as null for now (not in API yet) 🔥
                'vitamin_a' => null,
                'vitamin_c' => null,
                'calcium' => null,
                'iron' => null,
            ];
        }

        // Fallback: Return empty object if no nutrition data
        return [];
    }

    /**
     * Get nutrition_per_100g flag
     * aziz: Check if nutrition is per 100g 🔥
     */
    public function getNutritionPer100gAttribute(): bool
    {
        // Default to false, could be stored in database if needed
        return false;
    }

    /**
     * Get nutrition_source
     * aziz: Get nutrition source (USDA, manual, etc.) 🔥
     */
    public function getNutritionSourceAttribute(): ?string
    {
        // Default to null, could be stored in database if needed
        return null;
    }

    /**
     * Get allergens information as structured array for API response
     * aziz: Format allergen data as structured array 🔥
     */
    public function getAllergensAttribute(): array
    {
        $allergens = $this->allergies ?? collect([]);
        
        if ($allergens->isEmpty()) {
            return [];
        }

        $formattedAllergens = [];
        $allergenNames = [];

        foreach ($allergens as $allergen) {
            $name = $allergen->allergy ?? '';
            $allergenNames[] = strtolower($name);

            // Get Arabic name from translations if available
            $nameAr = null;
            if (method_exists($allergen, 'translations') && $allergen->relationLoaded('translations')) {
                $translation = $allergen->translations->firstWhere('key', 'allergy');
                if ($translation) {
                    $nameAr = $translation->value;
                }
            }

            // Determine severity based on common allergen patterns
            $severity = 'medium'; // Default
            $lowerName = strtolower($name);
            if (stripos($lowerName, 'nut') !== false || stripos($lowerName, 'peanut') !== false) {
                $severity = 'high';
            } elseif (stripos($lowerName, 'gluten') !== false || stripos($lowerName, 'wheat') !== false) {
                $severity = 'high';
            }

            $formattedAllergens[] = [
                'id' => $allergen->id,
                'name' => $name,
                'name_ar' => $nameAr ?? $name, // Use name as fallback if no translation
                'icon' => null, // TODO: Add icon support if needed
                'severity' => $severity,
            ];
        }

        return $formattedAllergens;
    }

    /**
     * Check if item contains specific allergen types
     * aziz: Calculate allergen helper flags 🔥
     */
    public function getAllergenFlagsAttribute(): array
    {
        $allergens = $this->allergies ?? collect([]);
        $allergenNames = $allergens->pluck('allergy')->map(function($name) {
            return strtolower($name);
        })->toArray();

        $containsGluten = false;
        $containsDairy = false;
        $containsNuts = false;
        $containsEggs = false;

        foreach ($allergenNames as $allergen) {
            if (stripos($allergen, 'gluten') !== false || stripos($allergen, 'wheat') !== false) {
                $containsGluten = true;
            }
            if (stripos($allergen, 'dairy') !== false || stripos($allergen, 'milk') !== false || stripos($allergen, 'lactose') !== false) {
                $containsDairy = true;
            }
            if (stripos($allergen, 'nut') !== false || stripos($allergen, 'peanut') !== false || stripos($allergen, 'almond') !== false) {
                $containsNuts = true;
            }
            if (stripos($allergen, 'egg') !== false) {
                $containsEggs = true;
            }
        }

        return [
            'allergen_free' => $allergens->isEmpty(),
            'contains_nuts' => $containsNuts,
            'contains_gluten' => $containsGluten,
            'contains_dairy' => $containsDairy,
            'contains_eggs' => $containsEggs,
        ];
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }
    public function allergies()
    {
        return $this->belongsToMany(Allergy::class);
    }
    public function generic()
    {
        return $this->belongsToMany(GenericName::class,'item_generic_names');
    }
    public function nutritions()
    {
        return $this->belongsToMany(Nutrition::class);
    }
    public function itemNutritionValue()
    {
        return $this->hasOne(ItemNutritionValue::class);
    }
    
    // aziz: Presets relationship for food module - stores popular combinations 🔥
    public function presets()
    {
        return $this->hasMany(ItemPreset::class, 'item_id')->where('status', 1);
    }
    
    public function storage()
    {
        return $this->morphMany(Storage::class, 'data');
    }

    /**
     * Get favorites for this item
     * aziz: Polymorphic favorites relationship 🔥
     */
    public function favorites()
    {
        return $this->morphMany(UserFavorite::class, 'favoritable');
    }

    /**
     * Check if item is favorited by user
     * aziz: Check if user has favorited this item 🔥
     */
    public function isFavoritedBy($userId): bool
    {
        if (!$userId) {
            return false;
        }
        return UserFavorite::where('user_id', $userId)
            ->where('favoritable_type', self::class)
            ->where('favoritable_id', $this->id)
            ->exists();
    }

    /**
     * Calculate dietary information based on item properties and allergens
     * aziz: Calculate dietary flags for food items 🔥
     */
    public function calculateDietary(): array
    {
        // Get allergen names (lowercase for comparison)
        $allergenNames = $this->allergies->pluck('allergy')->map(function($name) {
            return strtolower($name);
        })->toArray();

        // Check for common allergens
        $containsGluten = false;
        $containsDairy = false;
        $containsNuts = false;
        $containsEggs = false;

        foreach ($allergenNames as $allergen) {
            if (stripos($allergen, 'gluten') !== false || stripos($allergen, 'wheat') !== false) {
                $containsGluten = true;
            }
            if (stripos($allergen, 'dairy') !== false || stripos($allergen, 'milk') !== false || stripos($allergen, 'lactose') !== false) {
                $containsDairy = true;
            }
            if (stripos($allergen, 'nut') !== false || stripos($allergen, 'peanut') !== false || stripos($allergen, 'almond') !== false) {
                $containsNuts = true;
            }
            if (stripos($allergen, 'egg') !== false) {
                $containsEggs = true;
            }
        }

        // Calculate dietary flags
        $isVegetarian = $this->veg == 1;
        $isVegan = $isVegetarian && !$containsDairy && !$containsEggs;
        $isHalal = $this->is_halal == 1;
        $isOrganic = $this->organic == 1;
        $isGlutenFree = !$containsGluten;
        $isDairyFree = !$containsDairy;
        $isNutFree = !$containsNuts;
        $isSugarFree = false; // TODO: Check nutrition data if available
        $isLowCarb = false; // TODO: Check nutrition data if available
        $isKeto = false; // TODO: Check nutrition data if available
        $isPaleo = false; // TODO: Check nutrition data if available

        return [
            'is_vegetarian' => $isVegetarian,
            'is_vegan' => $isVegan,
            'is_halal' => $isHalal,
            'is_organic' => $isOrganic,
            'is_gluten_free' => $isGlutenFree,
            'is_dairy_free' => $isDairyFree,
            'is_nut_free' => $isNutFree,
            'is_sugar_free' => $isSugarFree,
            'is_low_carb' => $isLowCarb,
            'is_keto' => $isKeto,
            'is_paleo' => $isPaleo,
        ];
    }

    /**
     * Get dietary information attribute
     * aziz: Accessor for dietary information 🔥
     */
    public function getDietaryAttribute($value): array
    {
        // If dietary is already calculated and stored in database, use it
        if ($value && is_array($value) && !empty($value)) {
            return $value;
        }

        // Otherwise, calculate it on the fly
        return $this->calculateDietary();
    }
    protected static function boot()
    {
        parent::boot();
        static::created(function ($item) {
            $item->slug = $item->generateSlug($item->name);
            $item->save();
        });
        static::saved(function ($model) {
            if($model->isDirty('image')){
                $value = Helpers::getDisk();

                DB::table('storages')->updateOrInsert([
                    'data_type' => get_class($model),
                    'data_id' => $model->id,
                    'key' => 'image',
                ], [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if($model->isDirty('images')){
                $value = Helpers::getDisk();

                DB::table('storages')->updateOrInsert([
                    'data_type' => get_class($model),
                    'data_id' => $model->id,
                    'key' => 'images',
                ], [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            // Invalidate category cache when item is created or updated
            if ($model->category_id) {
                CategoryCountService::invalidateCache($model->category_id);
            }
            
            // aziz: CRITICAL - Clear product cache when item price/discount changes 💰
            // Customers see wrong prices if cache isn't cleared!
            if ($model->isDirty(['price', 'discount', 'discount_type', 'cost', 'status'])) {
                self::clearProductCache($model);
            }
        });
        
        static::deleted(function ($model) {
            // Invalidate category cache when item is deleted
            if ($model->category_id) {
                CategoryCountService::invalidateCache($model->category_id);
            }
            // Clear product cache when item is deleted
            self::clearProductCache($model);
        });
    }
    
    /**
     * Clear all product-related caches for this item
     * aziz: CRITICAL - Prevents customers from seeing stale price data 💰
     */
    private static function clearProductCache($item)
    {
        $moduleId = config('module.current_module_data')['id'] ?? 'default';
        $locales = ['ar', 'en', 'fr']; // Common locales
        
        // Clear product detail cache (get_product endpoint)
        foreach ($locales as $locale) {
            $cacheKey = 'product_' . md5($item->id . '_' . $moduleId . '_' . $locale);
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            
            // Also clear by slug if slug exists
            if ($item->slug) {
                $slugCacheKey = 'product_' . md5($item->slug . '_' . $moduleId . '_' . $locale);
                \Illuminate\Support\Facades\Cache::forget($slugCacheKey);
            }
        }
        
        // Clear brand items cache if item has brand
        if ($item->brand_id) {
            \Illuminate\Support\Facades\Cache::forget("brand_items:brand_{$item->brand_id}:*");
        }
        
        // Clear store items cache
        if ($item->store_id) {
            \Illuminate\Support\Facades\Cache::forget("store_quick_load_*");
            \Illuminate\Support\Facades\Cache::forget("store_category_items_*");
        }
        
        // Clear category items cache
        if ($item->category_id) {
            \Illuminate\Support\Facades\Cache::forget("category_products:cat_{$item->category_id}:*");
        }
    }
    
    private function generateSlug($name)
    {
        $slug = Str::slug($name);
        if ($max_slug = static::where('slug', 'like',"{$slug}%")->latest('id')->value('slug')) {

            if($max_slug == $slug) return "{$slug}-2";

            $max_slug = explode('-',$max_slug);
            $count = array_pop($max_slug);
            if (isset($count) && is_numeric($count)) {
                $max_slug[]= ++$count;
                return implode('-', $max_slug);
            }
        }
        return $slug;
    }

}




