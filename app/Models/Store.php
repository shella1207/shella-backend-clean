<?php

namespace App\Models;

use App\Scopes\ZoneScope;
use Illuminate\Support\Str;
use App\CentralLogics\Helpers;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Database\Eloquent\Model;
use App\Mail\SubscriptionDeadLineWarning;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use App\Traits\ReportFilter;
use Modules\Rental\Entities\Trips;
use Modules\Rental\Entities\TripTransaction;
use Modules\Rental\Entities\Vehicle;
use Modules\Rental\Entities\VehicleDriver;
use Modules\Rental\Entities\VehicleIdentity;
use Modules\Rental\Entities\VehicleReview;
use App\Models\CategoryStoreProfitClass;
use App\Models\ProfitClass;
use App\Models\Category;

/**
 * Class Store
 *
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property string|null $logo
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $address
 * @property string|null $footer_text
 * @property float $minimum_order
 * @property float|null $comission
 * @property bool $schedule_order
 * @property bool $status
 * @property int $vendor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $free_delivery
 * @property string|null $rating
 * @property string|null $cover_photo
 * @property bool $delivery
 * @property bool $take_away
 * @property bool $item_section
 * @property float $tax
 * @property int|null $zone_id
 * @property bool $reviews_section
 * @property bool $active
 * @property string $off_day
 * @property string|null $gst
 * @property bool $self_delivery_system
 * @property bool $pos_system
 * @property float $minimum_shipping_charge
 * @property string|null $delivery_time
 * @property bool $veg
 * @property bool $non_veg
 * @property int $order_count
 * @property int $total_order
 * @property int $module_id
 * @property string $pickup_zone_id
 * @property int $order_place_to_schedule_interval
 * @property bool $featured
 * @property float $per_km_shipping_charge
 * @property bool $prescription_order
 * @property string|null $slug
 * @property float|null $maximum_shipping_charge
 * @property bool $cutlery
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $meta_image
 * @property bool $announcement
 * @property string|null $announcement_message
 * @property string|null $comment
 */

class Store extends Model
{
    use ReportFilter;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'logo',
        'latitude',
        'longitude',
        'address',
        'footer_text',
        'minimum_order',
        'comission',
        'schedule_order',
        'status',
        'vendor_id',
        'free_delivery',
        'rating',
        'cover_photo',
        'delivery',
        'take_away',
        'item_section',
        'tax',
        'zone_id',
        'reviews_section',
        'active',
        'off_day',
        'gst',
        'self_delivery_system',
        'pos_system',
        'minimum_shipping_charge',
        'delivery_time',
        'veg',
        'non_veg',
        'order_count',
        'total_order',
        'module_id',
        'pickup_zone_id',
        'order_place_to_schedule_interval',
        'featured',
        'per_km_shipping_charge',
        'prescription_order',
        'slug',
        'maximum_shipping_charge',
        'cutlery',
        'meta_title',
        'meta_description',
        'meta_image',
        'announcement',
        'announcement_message',
        'comment',
        'deliveryfee_tax',
        'p_margin',
        'tax_cal',
        'first_km_fee',
        'first_km_distance',
        'badges',
        'tags',
        'gst_status',
        'open',
        'gst_code',
        'items_count',
        'rating_count',
        'avg_rating',
        'reviews_comments_count',
        'package_id',
        'logo_blur_hash',
        'cover_photo_blur_hash',
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'deliveryfee_tax'=> 'float',
        'p_margin' => 'float',
        'minimum_order' => 'float',
        'comission' => 'float',
        'tax' => 'float',
        'tax_cal'=> 'string',
        'minimum_shipping_charge' => 'float',
        'maximum_shipping_charge'=>'float',
        'per_km_shipping_charge' => 'float',
        'first_km_fee' => 'float',
        'first_km_distance' => 'float',
        'schedule_order'=>'boolean',
        'free_delivery'=>'boolean',
        'vendor_id'=>'integer',
        'status'=>'integer',
        'delivery'=>'boolean',
        'take_away'=>'boolean',
        'zone_id'=>'integer',
        'module_id'=>'integer',
        'badges' => 'array',
        'tags' => 'array',
        'item_section'=>'boolean',
        'reviews_section'=>'boolean',
        'active'=>'boolean',
        'gst_status'=>'boolean',
        'pos_system'=>'boolean',
        'cutlery'=>'boolean',
        'self_delivery_system'=>'integer',
        'open'=>'integer',
        'gst_code'=>'string',
        'off_day'=>'string',
        'gst'=>'string',
        'veg'=>'integer',
        'non_veg'=>'integer',
        'order_place_to_schedule_interval'=>'integer',
        'featured'=>'integer',
        'items_count'=>'integer',
        'prescription_order'=>'boolean',
        'announcement'=>'integer',
        'rating_count'=>'integer',
        'avg_rating'=>'float',
        'reviews_comments_count'=>'integer',
        'package_id'=>'integer',
        'distance' => 'float',
    ];

    /**
     * @var string[]
     */
    protected $appends = ['gst_status','gst_code','logo_full_url','cover_photo_full_url','meta_image_full_url'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'gst'
    ];

    /**
     * @return MorphMany
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translationable');
    }

    public function updateRelationProductPrices($profit_class, $category){
        // $cat = $this->categories()->where('categories.id', $category->id)->first();
        $products = Item::where('category_id', $category->id)
            ->where('store_id', $this->id)
            ->get();
        foreach ($products as $product) {
            $priceMargin = $product->p_margin / 100;
            if (!$product->cat_exclude && !$product->store_exclude) {
                $priceMargin += $profit_class->p_margin / 100 + $this->p_margin / 100;
            } elseif ($product->cat_exclude && !$product->store_exclude) {
                $priceMargin += $this->p_margin / 100;
            } elseif (!$product->cat_exclude && $product->store_exclude) {
                $priceMargin += $profit_class->p_margin / 100;
            }
            $product->price = $product->cost + ($product->cost * $priceMargin);
            $product->save();
        }
    }

    public function updateAllProductPrices()
    {
        foreach($this->categories as $category){
            $relation = CategoryStoreProfitClass::where('category_id', $category->id)
                ->whereJsonContains('store_ids', "$this->id")
                ->first();
            if ($relation) {
                $profit_class = ProfitClass::find($relation->profit_class_id);
                $profit_class->updateStoreProductPricesPc($profit_class->p_margin, $this, $category);
            } else {
                $category->updateStoreProductPricesCat($this);
            }
        }
    }
    /**
     * @param $value
     * @return mixed
     */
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

    /**
     * @param $value
     * @return mixed
     */
    public function getAddressAttribute($value): mixed
    {
        if (count($this->translations) > 0) {
            foreach ($this->translations as $translation) {
                if ($translation['key'] == 'address') {
                    return $translation['value'];
                }
            }
        }

        return $value;
    }
    public function getSubSelfDeliveryAttribute(): mixed
    {
        if( $this->store_business_model == 'subscription' && isset($this->store_sub)){
            return (int)   $this->store_sub?->self_delivery ;
            unset($this->store_sub);
        }
        return $this->self_delivery_system;
    }
    public function getChatPermissionAttribute(): mixed
    {
        if( $this->store_business_model == 'subscription' && isset($this->store_sub)){
            return (int)   $this->store_sub->chat ;
            unset($this->store_sub);
        }
        return 0;
    }
    public function getReviewPermissionAttribute(): mixed
    {
        if( $this->store_business_model == 'subscription' && isset($this->store_sub)){
            return (int)   $this->store_sub->review ;
            unset($this->store_sub);
        }
        return $this->reviews_section;
    }
    public function getIsValidSubscriptionAttribute(): mixed
    {
        if( $this->store_business_model == 'subscription' && isset($this->store_sub)){
            return (int)   1 ;
            unset($this->store_sub);
        }
        return 0;
    }
    public function getModuleTypeAttribute(): mixed
    {
        return $this->module?->module_type;
    }
    public function getProductUploaadCheckAttribute(): mixed
    {
        if( $this->store_business_model == 'subscription' && isset($this->store_sub) ){

            if($this->store_sub->max_product == 'unlimited' ){
                return 'unlimited';
            } else{
                if($this->module_type == 'rental'){
                    return  $this->vehicles()->where('status' , 1)->count() - $this->store_sub->max_product;
                }
                return  $this->items()->where('status' , 1)->withoutGlobalScope(\App\Scopes\StoreScope::class)->count() - $this->store_sub->max_product;
            }
            unset($this->store_sub);
        }
        return 'commission';
    }


    public function getLogoFullUrlAttribute(){
        $value = $this->logo;
        
        // aziz: If it's already a full URL (from external API), return it as-is 🔥
        if ($value && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://'))) {
            return $value;
        }
        
        // aziz: Get base URL from get_full_url 💀
        $baseUrl = null;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'logo') {
                    $baseUrl = Helpers::get_full_url('store',$value,$storage['value']);
                    break;
                }
            }
        }
        
        if ($baseUrl === null) {
            $baseUrl = Helpers::get_full_url('store',$value,'public');
        }
        
        // Principal Backend Architect: Apply Cloudflare transformation with store_logo priority 🔥
        // Use updated_at timestamp for static asset hashing (ensures consistent URLs between List and Detail APIs)
        // Fallback to '1' if updated_at is missing to prevent URL entropy
        $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
        return Helpers::get_optimized_image_url($baseUrl, 'store_logo', null, [], $version);
    }
    public function getCoverPhotoFullUrlAttribute(){
        $value = $this->cover_photo;
        
        // aziz: If it's already a full URL (from external API), return it as-is 🔥
        if ($value && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://'))) {
            return $value;
        }
        
        // aziz: Get base URL from get_full_url 💀
        $baseUrl = null;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'cover_photo') {
                    $baseUrl = Helpers::get_full_url('store/cover',$value,$storage['value']);
                    break;
                }
            }
        }
        
        if ($baseUrl === null) {
            $baseUrl = Helpers::get_full_url('store/cover',$value,'public');
        }
        
        // Principal Backend Architect: Apply Cloudflare transformation with store_cover priority 🔥
        // Use updated_at timestamp for static asset hashing (ensures consistent URLs between List and Detail APIs)
        // Fallback to '1' if updated_at is missing to prevent URL entropy
        $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
        return Helpers::get_optimized_image_url($baseUrl, 'store_cover', null, [], $version);
    }
    
    /**
     * Get logo thumbnail URL (200×200) for list views
     * Uses CDN transformation to generate optimized thumbnail
     * 
     * @return string|null
     */
    public function getLogoThumbUrlAttribute(): ?string
    {
        $value = $this->logo;
        
        // aziz: If it's already a full URL (from external API), use it directly 🔥
        // This ensures thumb URLs use the same base URL as full URLs
        if ($value && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://'))) {
            // External URL - apply CDN transformation with explicit 200×200 size
            $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
            return Helpers::get_optimized_image_url(
                $value,
                'store_logo',
                null,
                ['width' => 200, 'height' => 200], // Explicit 200×200 thumbnail
                $version
            );
        }
        
        // Get base URL from get_full_url (same logic as getLogoFullUrlAttribute)
        $baseUrl = null;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'logo') {
                    $baseUrl = Helpers::get_full_url('store', $value, $storage['value']);
                    break;
                }
            }
        }
        
        if ($baseUrl === null) {
            $baseUrl = Helpers::get_full_url('store', $value, 'public');
        }
        
        // Apply CDN transformation with explicit 200×200 dimensions
        $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
        return Helpers::get_optimized_image_url(
            $baseUrl,
            'store_logo',
            null,
            ['width' => 200, 'height' => 200], // Explicit 200×200 thumbnail
            $version
        );
    }
    
    /**
     * Get cover photo thumbnail URL (400×225) for list views
     * Uses CDN transformation to generate optimized thumbnail
     * 
     * @return string|null
     */
    public function getCoverPhotoThumbUrlAttribute(): ?string
    {
        $value = $this->cover_photo;
        
        // aziz: If it's already a full URL (from external API), use it directly 🔥
        // This ensures thumb URLs use the same base URL as full URLs
        if ($value && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://'))) {
            // External URL - apply CDN transformation with explicit 520×300 size
            $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
            return Helpers::get_optimized_image_url(
                $value,
                'store_cover',
                null,
                ['width' => 520, 'height' => 300], // Explicit 520×300 thumbnail (2x retina for 260px cards)
                $version
            );
        }
        
        // Get base URL from get_full_url (same logic as getCoverPhotoFullUrlAttribute)
        $baseUrl = null;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'cover_photo') {
                    $baseUrl = Helpers::get_full_url('store/cover', $value, $storage['value']);
                    break;
                }
            }
        }
        
        if ($baseUrl === null) {
            $baseUrl = Helpers::get_full_url('store/cover', $value, 'public');
        }
        
        // Apply CDN transformation with explicit 520×300 dimensions
        $version = $this->updated_at ? (string)$this->updated_at->timestamp : '1';
        return Helpers::get_optimized_image_url(
            $baseUrl,
            'store_cover',
            null,
            ['width' => 520, 'height' => 300], // Explicit 520×300 thumbnail (2x retina for 260px cards)
            $version
        );
    }
    
    public function getMetaImageFullUrlAttribute(){
        $value = $this->meta_image;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'meta_image') {
                    return Helpers::get_full_url('store',$value,$storage['value']);
                }
            }
        }

        return Helpers::get_full_url('store',$value,'public');
    }

    public function tax_classes(){
        return $this->hasMany(TaxClass::class, 'store_id');
    }

    // public function profit_classes(){
    //     return $this->hasMany(ProfitClass::class, 'store_id');
    // }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }


    /**
     * @return BelongsTo
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPackage::class,'package_id');
    }

    /**
     * @return HasOne
     */

    public function store_sub(): HasOne
    {
        return $this->hasOne(StoreSubscription::class)->where('status',1)->latestOfMany();
    }
    /**
     * @return HasMany
     */
    public function store_subs(): HasMany
    {
        return $this->hasMany(StoreSubscription::class,'store_id');
    }
    /**
     * @return HasOne
     */
    public function store_sub_trans(): HasOne
    {
        return $this->hasOne(SubscriptionTransaction::class)->latest();
    }
    public function store_all_sub_trans(): HasMany
    {
        return $this->hasMany(SubscriptionTransaction::class);
    }
    /**
     * @return HasOne
     */
    public function store_sub_update_application(): HasOne
    {
        return $this->hasOne(StoreSubscription::class)->latestOfMany();
    }

    /**
     * @return BelongsTo
     */
    public function vendor(): BelongsTo
    {
        // Fix: Always use fully qualified name to avoid autoload issues
        // Try to use Vendor class, but fallback gracefully if it doesn't exist (opcache issue)
        $vendorClass = 'App\Models\Vendor';
        try {
            // Check if class exists and can be instantiated
            if (class_exists($vendorClass) && is_subclass_of($vendorClass, \Illuminate\Database\Eloquent\Model::class)) {
                return $this->belongsTo($vendorClass);
            }
        } catch (\Throwable $e) {
            // If Vendor class can't be loaded, use User as fallback
        }
        // Fallback: Return a relationship that won't fail but returns null
        return $this->belongsTo(\App\Models\User::class, 'vendor_id')->whereRaw('1 = 0');
    }

    /**
     * @return BelongsTo
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /**
     * @return HasMany
     */
    public function itemsForReorder(): HasMany
    {
        return $this->items()->orderby('avg_rating','desc')->orderby('recommended','desc');
    }

    /**
     * @return HasMany
     */
    public function activeCoupons(): HasMany
    {
        return $this->hasMany(Coupon::class)->where('status', '=', 1)->whereDate('expire_date', '>=', date('Y-m-d'))->whereDate('start_date', '<=', date('Y-m-d'));
    }
    public function coupon(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * @return HasMany
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(StoreSchedule::class)->orderBy('opening_time');
    }

    /**
     * Get favorites for this store
     * aziz: Polymorphic favorites relationship 🔥
     */
    public function favorites()
    {
        return $this->morphMany(UserFavorite::class, 'favoritable');
    }

    /**
     * Check if store is favorited by user
     * aziz: Check if user has favorited this store 🔥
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
     * Check if store is open now based on schedule
     * aziz: Real-time store status check 🔥
     */
    public function isOpenNow(): bool
    {
        $now = now();
        $currentDay = $now->dayOfWeek; // 0 = Sunday, 1 = Monday, etc.
        $currentTime = $now->format('H:i:s');

        $schedule = $this->schedules()->where('day', $currentDay)->first();
        
        if (!$schedule) {
            return false;
        }

        $openingTime = $schedule->opening_time;
        $closingTime = $schedule->closing_time;

        // Handle time format (could be H:i or H:i:s)
        if (strlen($openingTime) == 5) {
            $openingTime .= ':00';
        }
        if (strlen($closingTime) == 5) {
            $closingTime .= ':00';
        }

        return $currentTime >= $openingTime && $currentTime <= $closingTime;
    }

    /**
     * Get next opening time for the store
     * aziz: Calculate when store will open next 🔥
     */
    public function getNextOpeningTime(): ?string
    {
        $now = now();
        $currentDay = $now->dayOfWeek;
        $currentTime = $now->format('H:i:s');

        // Check today first
        $todaySchedule = $this->schedules()->where('day', $currentDay)->first();
        if ($todaySchedule) {
            $openingTime = $todaySchedule->opening_time;
            if (strlen($openingTime) == 5) {
                $openingTime .= ':00';
            }

            if ($currentTime < $openingTime) {
                // Store opens later today
                return $now->format('Y-m-d') . ' ' . $openingTime;
            }
        }

        // Find next day with schedule
        $schedules = $this->schedules()->orderBy('day')->get();
        $daysOfWeek = [0, 1, 2, 3, 4, 5, 6]; // Sunday to Saturday
        
        for ($i = 1; $i <= 7; $i++) {
            $nextDay = ($currentDay + $i) % 7;
            $schedule = $schedules->firstWhere('day', $nextDay);
            
            if ($schedule) {
                $openingTime = $schedule->opening_time;
                if (strlen($openingTime) == 5) {
                    $openingTime .= ':00';
                }
                $nextDate = $now->copy()->addDays($i);
                return $nextDate->format('Y-m-d') . ' ' . $openingTime;
            }
        }

        return null;
    }

    /**
     * Get next closing time for the store
     * aziz: Calculate when store will close next 🔥
     */
    public function getNextClosingTime(): ?string
    {
        $now = now();
        $currentDay = $now->dayOfWeek;
        $currentTime = $now->format('H:i:s');

        // Check today's schedule
        $todaySchedule = $this->schedules()->where('day', $currentDay)->first();
        if ($todaySchedule) {
            $closingTime = $todaySchedule->closing_time;
            if (strlen($closingTime) == 5) {
                $closingTime .= ':00';
            }

            if ($currentTime < $closingTime) {
                // Store closes later today
                return $now->format('Y-m-d') . ' ' . $closingTime;
            }
        }

        // Find next day with schedule
        $schedules = $this->schedules()->orderBy('day')->get();
        $daysOfWeek = [0, 1, 2, 3, 4, 5, 6]; // Sunday to Saturday
        
        for ($i = 1; $i <= 7; $i++) {
            $nextDay = ($currentDay + $i) % 7;
            $schedule = $schedules->firstWhere('day', $nextDay);
            
            if ($schedule) {
                $closingTime = $schedule->closing_time;
                if (strlen($closingTime) == 5) {
                    $closingTime .= ':00';
                }
                $nextDate = $now->copy()->addDays($i);
                return $nextDate->format('Y-m-d') . ' ' . $closingTime;
            }
        }

        return null;
    }

    /**
     * Get formatted schedule object for API response
     * aziz: Format schedule data for API 🔥
     */
    public function getScheduleAttribute(): array
    {
        $schedules = $this->schedules;
        $dayNames = [
            0 => 'sunday',
            1 => 'monday',
            2 => 'tuesday',
            3 => 'wednesday',
            4 => 'thursday',
            5 => 'friday',
            6 => 'saturday'
        ];

        $formattedSchedule = [];
        
        foreach ($schedules as $schedule) {
            $dayName = $dayNames[$schedule->day] ?? 'unknown';
            
            $openingTime = $schedule->opening_time;
            $closingTime = $schedule->closing_time;
            
            // Ensure time format is H:i:s
            if (strlen($openingTime) == 5) {
                $openingTime .= ':00';
            }
            if (strlen($closingTime) == 5) {
                $closingTime .= ':00';
            }

            $formattedSchedule[$dayName] = [
                'opening_time' => $openingTime,
                'closing_time' => $closingTime,
                'is_open' => false, // Will be calculated per day
                'break_start' => null, // TODO: Add break times if needed
                'break_end' => null,
            ];
        }

        // Fill in missing days with closed status
        foreach ($dayNames as $dayNum => $dayName) {
            if (!isset($formattedSchedule[$dayName])) {
                $formattedSchedule[$dayName] = [
                    'opening_time' => null,
                    'closing_time' => null,
                    'is_open' => false,
                    'break_start' => null,
                    'break_end' => null,
                ];
            }
        }

        return $formattedSchedule;
    }

    /**
     * Parse delivery_time to extract min and max times in minutes
     * aziz: Parse delivery time string 🔥
     */
    public function parseDeliveryTime(): array
    {
        $deliveryTime = $this->delivery_time ?? '';
        
        if (empty($deliveryTime)) {
            return [
                'minimum_delivery_time' => null,
                'maximum_delivery_time' => null,
                'delivery_time_range' => null,
            ];
        }

        // Handle different formats: "15-30 min", "15 - 30 min", "15-30 mins", etc.
        $timeRange = preg_replace('/[^0-9\-\s]/', '', $deliveryTime); // Remove non-numeric, dash, space
        $times = preg_split('/[\s]*\-[\s]*/', trim($timeRange));
        
        $minTime = isset($times[0]) ? (int)trim($times[0]) : null;
        $maxTime = isset($times[1]) ? (int)trim($times[1]) : $minTime;

        // Check if time is in hours (e.g., "2 hours" or "2-3 hours")
        if (stripos($deliveryTime, 'hour') !== false) {
            $minTime = $minTime ? $minTime * 60 : null; // Convert to minutes
            $maxTime = $maxTime ? $maxTime * 60 : null;
        }

        return [
            'minimum_delivery_time' => $minTime,
            'maximum_delivery_time' => $maxTime,
            'delivery_time_range' => $this->delivery_time,
        ];
    }

    /**
     * Calculate estimated wait time from current orders
     * aziz: Estimate wait time based on current orders 🔥
     */
    public function getEstimatedWaitTime(): ?string
    {
        // Count current orders (pending, confirmed, processing, out_for_delivery)
        $currentOrdersCount = \App\Models\Order::where('store_id', $this->id)
            ->whereIn('order_status', ['pending', 'confirmed', 'processing', 'out_for_delivery'])
            ->where('module_id', $this->module_id ?? config('module.current_module_data')['id'] ?? null)
            ->count();

        if ($currentOrdersCount == 0) {
            return null;
        }

        // Average preparation time per order (default: 15 minutes)
        $avgPreparationTime = 15;
        $estimatedMinutes = $currentOrdersCount * $avgPreparationTime;

        // Get delivery time range
        $deliveryTime = $this->parseDeliveryTime();
        $minDeliveryTime = $deliveryTime['minimum_delivery_time'] ?? 0;

        // Total estimated time = preparation + delivery
        $totalMinutes = $estimatedMinutes + $minDeliveryTime;

        if ($totalMinutes < 60) {
            return $totalMinutes . ' min';
        } else {
            $hours = floor($totalMinutes / 60);
            $minutes = $totalMinutes % 60;
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ($minutes > 0 ? ' ' . $minutes . ' min' : '');
        }
    }

    /**
     * Get delivery information object for API response
     * aziz: Format delivery data for API 🔥
     */
    public function getDeliveryAttribute(): array
    {
        $deliveryTime = $this->parseDeliveryTime();
        $deliveryTimeRange = $deliveryTime['delivery_time_range'] ?? null;
        $minDeliveryTime = $deliveryTime['minimum_delivery_time'] ?? null;
        $maxDeliveryTime = $deliveryTime['maximum_delivery_time'] ?? null;

        // Calculate delivery fee (use minimum_shipping_charge)
        $deliveryFee = $this->free_delivery ? 0.00 : ($this->minimum_shipping_charge ?? 0.00);

        // Free delivery threshold (could be based on minimum_order, but typically stores have free_delivery flag)
        $freeDeliveryThreshold = $this->free_delivery ? null : ($this->minimum_order ?? null);

        // Preparation time (approximate, can be calculated from orders)
        $preparationTime = '15-20 min'; // Default, could be calculated from average order prep time

        // Estimated wait time from current orders
        $estimatedWaitTime = $this->getEstimatedWaitTime();

        return [
            'delivery_available' => (bool)($this->delivery ?? false),
            'delivery_time_range' => $deliveryTimeRange,
            'minimum_delivery_time' => $minDeliveryTime,
            'maximum_delivery_time' => $maxDeliveryTime,
            'delivery_radius' => 10, // Default, could be configured per store
            'delivery_fee' => round($deliveryFee, 2),
            'free_delivery_threshold' => $freeDeliveryThreshold ? round($freeDeliveryThreshold, 2) : null,
            'takeaway_available' => (bool)($this->take_away ?? false),
            'takeaway_time' => $preparationTime, // Same as preparation time for takeaway
            'dine_in_available' => false, // Not implemented yet
            'preparation_time' => $preparationTime,
            'estimated_wait_time' => $estimatedWaitTime,
        ];
    }

    /**
     * Check if store is busy based on current orders
     * aziz: Check store busy status 🔥
     */
    public function isBusy(): bool
    {
        $currentOrdersCount = $this->getCurrentOrdersCount();
        // Consider store busy if more than 10 orders
        return $currentOrdersCount > 10;
    }

    /**
     * Get busy level based on current orders
     * aziz: Calculate busy level 🔥
     */
    public function getBusyLevel(): string
    {
        $currentOrdersCount = $this->getCurrentOrdersCount();

        if ($currentOrdersCount == 0) {
            return 'quiet';
        } elseif ($currentOrdersCount <= 5) {
            return 'normal';
        } elseif ($currentOrdersCount <= 10) {
            return 'busy';
        } else {
            return 'very_busy';
        }
    }

    /**
     * Get current orders count (pending, confirmed, processing, out_for_delivery)
     * aziz: Count current active orders 🔥
     */
    public function getCurrentOrdersCount(): int
    {
        $moduleId = $this->module_id ?? config('module.current_module_data')['id'] ?? null;
        
        return \App\Models\Order::where('store_id', $this->id)
            ->whereIn('order_status', ['pending', 'confirmed', 'processing', 'out_for_delivery'])
            ->when($moduleId, function($query) use ($moduleId) {
                $query->where('module_id', $moduleId);
            })
            ->count();
    }

    /**
     * Get next available slot for scheduled orders
     * aziz: Calculate next available slot 🔥
     */
    public function getNextAvailableSlot(): ?string
    {
        // Check if store accepts scheduled orders
        if (!$this->schedule_order) {
            return null;
        }

        $now = now();
        $currentDay = $now->dayOfWeek;
        
        // Get today's schedule
        $todaySchedule = $this->schedules()->where('day', $currentDay)->first();
        if (!$todaySchedule) {
            return null;
        }

        $currentTime = $now->format('H:i:s');
        $openingTime = $todaySchedule->opening_time;
        $closingTime = $todaySchedule->closing_time;

        // Handle time format
        if (strlen($openingTime) == 5) {
            $openingTime .= ':00';
        }
        if (strlen($closingTime) == 5) {
            $closingTime .= ':00';
        }

        // Check if store is open now
        if ($currentTime >= $openingTime && $currentTime < $closingTime) {
            // Store is open, next slot is now + order_place_to_schedule_interval
            $intervalMinutes = $this->order_place_to_schedule_interval ?? 30;
            $nextSlot = $now->copy()->addMinutes($intervalMinutes);
            
            // Make sure next slot is before closing time
            if ($nextSlot->format('H:i:s') < $closingTime) {
                return $nextSlot->format('Y-m-d H:i:s');
            }
        }

        // Store is closed, return next opening time
        $nextOpening = $this->getNextOpeningTime();
        return $nextOpening ? date('Y-m-d', strtotime($nextOpening)) . ' ' . $openingTime : null;
    }

    /**
     * Get status information object for API response (with caching)
     * aziz: Format status data for API with caching 🔥
     */
    /**
     * Get status information object for API response (with caching)
     * aziz: Format status data for API with caching 🔥
     * aziz: Array-Object Aware - Use data_get() to prevent crashes during serialization transitions 💀
     */
    public function getStatusAttribute(): array
    {
        $storeId = data_get($this, 'id');
        if (!$storeId) {
            // Return safe default if model is in transition state
            return [
                'is_open' => false,
                'is_busy' => false,
                'busy_level' => 'normal',
                'current_orders' => 0,
                'estimated_wait_time' => null,
                'next_available_slot' => null,
                'delivery_available' => false,
                'takeaway_available' => false,
                'last_updated' => now()->format('Y-m-d H:i:s'),
            ];
        }
        
        $moduleId = data_get($this, 'module_id') ?? config('module.current_module_data')['id'] ?? null;
        $cacheKey = "store_status_{$storeId}_{$moduleId}";

        // Cache for 1 minute (real-time status updates)
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addMinute(), function () {
            $currentOrdersCount = $this->getCurrentOrdersCount();
            $estimatedWaitTime = $this->getEstimatedWaitTime();
            $nextAvailableSlot = $this->getNextAvailableSlot();

            return [
                'is_open' => $this->isOpenNow() ?? false,
                'is_busy' => $this->isBusy(),
                'busy_level' => $this->getBusyLevel(),
                'current_orders' => $currentOrdersCount,
                'estimated_wait_time' => $estimatedWaitTime,
                'next_available_slot' => $nextAvailableSlot,
                'delivery_available' => (bool)(data_get($this, 'delivery') ?? false),
                'takeaway_available' => (bool)(data_get($this, 'take_away') ?? false),
                'last_updated' => now()->format('Y-m-d H:i:s'),
            ];
        });
    }

    /**
     * Generate badges based on store criteria
     * aziz: Auto-generate store badges 🔥
     */
    public function generateBadges(): array
    {
        $badges = [];

        // Fast Delivery badge (delivery_time < 30 min)
        $deliveryTime = $this->parseDeliveryTime();
        $maxDeliveryTime = $deliveryTime['maximum_delivery_time'] ?? null;
        if ($maxDeliveryTime && $maxDeliveryTime < 30) {
            $badges[] = [
                'type' => 'fast_delivery',
                'label' => 'Fast Delivery',
                'label_ar' => 'توصيل سريع',
                'icon' => null, // TODO: Add icon URL if available
                'color' => '#00FF00',
            ];
        }

        // Highly Rated badge (avg_rating >= 4.5)
        $ratings = \App\CentralLogics\StoreLogic::calculate_store_rating($this->rating ?? '');
        $avgRating = $ratings['rating'] ?? 0;
        if ($avgRating >= 4.5 && ($ratings['total'] ?? 0) > 0) {
            $badges[] = [
                'type' => 'high_rated',
                'label' => 'Highly Rated',
                'label_ar' => 'تقييم عالي',
                'icon' => null,
                'color' => '#FFD700',
            ];
        }

        // Popular badge (order_count > 100)
        if ($this->order_count > 100) {
            $badges[] = [
                'type' => 'popular',
                'label' => 'Popular',
                'label_ar' => 'شائع',
                'icon' => null,
                'color' => '#FF6347',
            ];
        }

        // New badge (created_at < 30 days ago)
        $daysSinceCreation = $this->created_at ? now()->diffInDays($this->created_at) : null;
        if ($daysSinceCreation !== null && $daysSinceCreation < 30) {
            $badges[] = [
                'type' => 'new',
                'label' => 'New',
                'label_ar' => 'جديد',
                'icon' => null,
                'color' => '#00CED1',
            ];
        }

        return $badges;
    }

    /**
     * Get badges attribute (auto-generate if not stored)
     * aziz: Accessor for badges 🔥
     */
    public function getBadgesAttribute($value): array
    {
        // If badges are already stored in database, use them
        if ($value && is_array($value) && !empty($value)) {
            return $value;
        }

        // Otherwise, auto-generate badges
        return $this->generateBadges();
    }

    /**
     * Get tags attribute
     * aziz: Accessor for tags 🔥
     */
    public function getTagsAttribute($value): array
    {
        return $value && is_array($value) ? $value : [];
    }

    /**
     * @return HasMany
     */
    public function deliverymen(): HasMany
    {
        return $this->hasMany(DeliveryMan::class);
    }

    /**
     * @return HasMany
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trips::class, 'provider_id');
    }


    public function todays_trip_earning()
    {
        return $this->hasMany(TripTransaction::class, 'provider_id')->whereDate('created_at',now());
    }

    public function this_week_trip_earning()
    {
        return $this->hasMany(TripTransaction::class, 'provider_id')->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
    }

    public function this_month_trip_earning()
    {
        return $this->hasMany(TripTransaction::class, 'provider_id')->whereMonth('created_at', date('m'))->whereYear('created_at', date('Y'));
    }


    /**
     * @return HasOne
     */
    public function discount(): HasOne
    {
        return $this->hasOne(Discount::class);
    }

    /**
     * @return BelongsTo
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    /**
     * aziz: Get pickup zones for this store 🔥
     * aziz: Many-to-many relationship through store_pickup_zones pivot table 💀
     * aziz: Used for stores that deliver to multiple zones 🚀
     * 
     * @return BelongsToMany
     */
    public function pickupZones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class, 'store_pickup_zones', 'store_id', 'zone_id');
    }

    /**
     * aziz: Get store group this store belongs to 🔥
     * aziz: Groups stores with same brand/name so customers see ONE entry 💀
     */
    public function storeGroup(): BelongsTo
    {
        return $this->belongsTo(StoreGroup::class, 'store_group_id');
    }

    /**
     * aziz: Get all stores in the same group (including this store) 🔥
     * aziz: Used to aggregate items from all locations 💀
     */
    public function groupStores()
    {
        if ($this->store_group_id) {
            return Store::where('store_group_id', $this->store_group_id);
        }
        // aziz: If no group, return only this store 💀
        return Store::where('id', $this->id);
    }


    public function getPickupZones()
    {
        return Zone::whereIn('id', json_decode($this->pickup_zone_id))->get();
    }

    /**
     * @return BelongsToMany
     */
    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class);
    }

    /**
     * @return HasMany
     */
    public function itemCampaigns(): HasMany
    {
        return $this->hasMany(ItemCampaign::class);
    }

    /**
     * @return HasManyThrough
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Item::class);
    }
    public function vehicle_reviews(): HasMany
    {
        return $this->hasMany(VehicleReview::class,'provider_id');
    }

    public function reviews_comments()
    {
        return $this->reviews()->whereNotNull('comment');
    }

    /**
     * @return HasOne
     */
    public function disbursement_method(): HasOne
    {
        return $this->hasOne(DisbursementWithdrawalMethod::class)->where('is_default',1);
    }

    public function scopeWithoutModule($query, $moduleType)
    {
        return $query->whereHas('module', function ($q) use ($moduleType) {
            $q->whereNot('module_type', $moduleType);
        });
    }

       /**
     * @param $value
     * @return bool
     */
    public function getScheduleOrderAttribute($value): bool
    {
        return (boolean)(\App\CentralLogics\Helpers::schedule_order()?$value:0);
    }

    /**
     * @param $value
     * @return array
     */
    public function getRatingAttribute($value): array
    {
        $ratings = $value ? json_decode($value, true) : [];
        $rating5 = $ratings?$ratings[5]:0;
        $rating4 = $ratings?$ratings[4]:0;
        $rating3 = $ratings?$ratings[3]:0;
        $rating2 = $ratings?$ratings[2]:0;
        $rating1 = $ratings?$ratings[1]:0;
        return [$rating5, $rating4, $rating3, $rating2, $rating1];
    }

    /**
     * @return bool
     */
    public function getGstStatusAttribute(): bool
    {
        return (boolean)($this->gst?json_decode($this->gst, true)['status']:0);
    }

    /**
     * @return string
     */
    public function getGstCodeAttribute(): string
    {
        return (string)($this->gst?json_decode($this->gst, true)['code']:'');
    }

    /**
     * @param $query
     * @param $module_id
     * @return mixed
     */
    public function scopeModule($query, $module_id): mixed
    {
        return $query->where('module_id', $module_id);
    }

    public function scopeWithModuleType($query, $moduleType)
    {
        return $query->whereHas('module', function ($q) use ($moduleType) {
            $q->where('module_type', $moduleType);
        });
    }


    /**
     * @param $query
     * @return void
     */
    public function scopeDelivery($query): void
    {
        $query->where('delivery',1);
    }

    /**
     * @param $query
     * @return void
     */
    public function scopeTakeaway($query): void
    {
        $query->where('take_away',1);
    }

    /**
     * @param $query
     * @return mixed
     */
    public function scopeActive($query): mixed
    {
        $query =  $query->where('status', 1)
        ->where(function($query) {
            $query->where('store_business_model', 'commission')
                    ->orWhereHas('store_sub', function($query) {
                        $query->where(function($query) {
                            $query->where('max_order', 'unlimited')->orWhere('max_order', '>', 0);
                        });
                    });
            });
        return $query;
    }

    /**
     * @param $query
     * @return mixed
     */
    public function scopeFeatured($query): mixed
    {
        return $query->where('featured', '=', 1);
    }

    /**
     * @param $query
     * @return mixed
     */
    public function scopeOpened($query): mixed
    {
        return $query->where('active', 1);
    }


    /**
     * @param $query
     * @param $longitude
     * @param $latitude
     * @return void
     */
    public function scopeWithOpen($query, $longitude, $latitude): void
    {
        $query->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = '.now()->dayOfWeek.' and `store_schedule`.`opening_time` < "'.now()->format('H:i:s').'" and `store_schedule`.`closing_time` >"'.now()->format('H:i:s').'") > 0), true, false) as open,ST_Distance_Sphere(point(longitude, latitude),point('.$longitude.', '.$latitude.')) as distance');
    }
    public function scopeWithOpenWithDeliveryTime($query, $longitude, $latitude): void
    {
        $query->selectRaw('*, IF(((select count(*) from `store_schedule` where `stores`.`id` = `store_schedule`.`store_id` and `store_schedule`.`day` = '.now()->dayOfWeek.' and `store_schedule`.`opening_time` < "'.now()->format('H:i:s').'" and `store_schedule`.`closing_time` >"'.now()->format('H:i:s').'") > 0), true, false) as open,ST_Distance_Sphere(point(longitude, latitude),point('.$longitude.', '.$latitude.')) as distance, CASE WHEN delivery_time IS NULL THEN 9999  WHEN delivery_time LIKE  "%hours%" THEN CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(delivery_time, "-", 1), " ", 1) AS UNSIGNED) * 60 WHEN delivery_time LIKE "%min%" OR delivery_time LIKE "%minute%" THEN CAST(SUBSTRING_INDEX(delivery_time, "-", 1) AS UNSIGNED) ELSE 9999 END AS min_delivery_time');
    }

    /**
     * @param $query
     * @return mixed
     */
    public function scopeWeekday($query): mixed
    {
        return $query->whereJsonDoesntContain('off_day', now()->dayOfWeek);
    }
    /**
     * @return void
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new ZoneScope);

        static::addGlobalScope('translate', function (Builder $builder) {
            $builder->with(['translations' => function($query){
                return $query->where('locale', app()->getLocale());
            }]);
        });

        static::addGlobalScope('storage', function ($builder) {
            $builder->with('storage');
        });

        // aziz: FLUTTER TEAM RESPONSE - DISABLED subscription validation in retrieved() event 🔥
        // This was causing 100 queries to business_settings table (one per store retrieved)
        // Flutter team approved removal - subscription validation should be moved to scheduled job
        // TODO: Move subscription validation logic to a scheduled job (run once per day, not on every store retrieval)
        /*
        static::retrieved(function () {
            // Helpers::disableStoreForOrderCancellation();
            $current_date = date('Y-m-d');
            // FIX: Replace missing getSettingsDataFromConfig with direct BusinessSetting query
            $check_daily_subscription_validity_check = BusinessSetting::where('key', 'check_daily_subscription_validity_check')->first();
            if(!$check_daily_subscription_validity_check){
                Helpers::insert_business_settings_key('check_daily_subscription_validity_check', $current_date);
                $check_daily_subscription_validity_check = BusinessSetting::where('key', 'check_daily_subscription_validity_check')->first();
            }

            if($check_daily_subscription_validity_check && $check_daily_subscription_validity_check?->value != $current_date){

                Store::whereHas('store_subs',function ($query)use($current_date){
                    $query->where('status',1)->whereDate('expiry_date', '<=', $current_date);
                })->update(['status' => 0,
                            'pos_system'=>1,
                            'self_delivery_system'=>1,
                            'reviews_section'=>1,
                            'free_delivery'=>0,
                            'store_business_model'=>'unsubscribed',
                            ]);
                StoreSubscription::where('status',1)->whereDate('expiry_date', '<=', $current_date)->update([
                    'status' => 0
                ]);

                // if (config('mail.status') && Helpers::get_mail_status('subscription_deadline_mail_status_store') == '1') {
                //     $subscription_deadline_warning_days = BusinessSetting::where('key','subscription_deadline_warning_days')->first()?->value ?? 7;

                //     $expire_soon= StoreSubscription::with('store:id,name,email')->where('status',1)->whereDate('expiry_date', Carbon::today()->addDays($subscription_deadline_warning_days))->get();

                //     try {
                //         foreach($expire_soon as $store){
                //             Mail::to($store->email)->send(new SubscriptionDeadLineWarning($store->name));
                //         }
                //     } catch (\Exception $ex) {
                //         info($ex->getMessage());
                //     }
                // }


                $check_daily_subscription_validity_check->value = $current_date;
                $check_daily_subscription_validity_check->save();
            }
        });
        */

    }

    /**
     * @param $query
     * @param $type
     * @return mixed
     */
    public function scopeType($query, $type): mixed
    {
        if($type == 'veg')
        {
            return $query->where('veg', true);
        }
        else if($type == 'non_veg')
        {
            return $query->where('non_veg', true);
        }

        return $query;

    }

    /**
     * @param $name
     * @return string
     */
    private function generateSlug($name): string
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
    public function storage()
    {
        return $this->morphMany(Storage::class, 'data');
    }


    /**
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();
        static::created(function ($store) {
            $store->slug = $store->generateSlug($store->name);
            $store->save();
        });
        static::saved(function ($model) {
            if($model->isDirty('logo')){
                $value = Helpers::getDisk();

                DB::table('storages')->updateOrInsert([
                    'data_type' => get_class($model),
                    'data_id' => $model->id,
                    'key' => 'logo',
                ], [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // aziz: Generate BlurHash for logo when it changes 🔥
                if ($model->logo && $model->logo !== 'def.png') {
                    try {
                        $disk = Helpers::getDisk();
                        $logoPath = 'store/' . $model->logo;
                        
                        if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($logoPath)) {
                            $fullPath = \Illuminate\Support\Facades\Storage::disk($disk)->path($logoPath);
                            $blurHash = Helpers::generateBlurHash($fullPath);
                            
                            if ($blurHash) {
                                // aziz: Update blur_hash without triggering another save event 💀
                                DB::table('stores')
                                    ->where('id', $model->id)
                                    ->update(['logo_blur_hash' => $blurHash]);
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Failed to generate BlurHash for store logo', [
                            'store_id' => $model->id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
            if($model->isDirty('cover_photo')){
                $value = Helpers::getDisk();

                DB::table('storages')->updateOrInsert([
                    'data_type' => get_class($model),
                    'data_id' => $model->id,
                    'key' => 'cover_photo',
                ], [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // aziz: Generate BlurHash for cover_photo when it changes 🔥
                if ($model->cover_photo && $model->cover_photo !== 'def.png') {
                    try {
                        $disk = Helpers::getDisk();
                        $coverPath = 'store/cover/' . $model->cover_photo;
                        
                        if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($coverPath)) {
                            $fullPath = \Illuminate\Support\Facades\Storage::disk($disk)->path($coverPath);
                            $blurHash = Helpers::generateBlurHash($fullPath);
                            
                            if ($blurHash) {
                                // aziz: Update blur_hash without triggering another save event 💀
                                DB::table('stores')
                                    ->where('id', $model->id)
                                    ->update(['cover_photo_blur_hash' => $blurHash]);
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Failed to generate BlurHash for store cover_photo', [
                            'store_id' => $model->id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
            if($model->isDirty('meta_image')){
                $value = Helpers::getDisk();

                DB::table('storages')->updateOrInsert([
                    'data_type' => get_class($model),
                    'data_id' => $model->id,
                    'key' => 'meta_image',
                ], [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }


    /**
     * @return HasOne
     */
    public function storeConfig(): HasOne
    {
        return $this->hasOne(StoreConfig::class);
    }


    /**
     * Get all of the comments for the Store
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasManyThrough
     */
    public function vehicle_identity(): HasManyThrough
    {
        return $this->hasManyThrough(VehicleIdentity::class, Vehicle::class, 'provider_id','vehicle_id','id','id');
    }
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class,'provider_id');
    }

    public function vehicleDriver(): HasMany
    {
        return $this->hasMany(VehicleDriver::class,'provider_id');
    }



        /**
     * @param $query
     * @param $type
     * @return mixed
     */
    public function scopeStoreModel($query, $type) : mixed
    {
        if($type == 'commission')
        {
            return $query->where('store_business_model', 'commission');
        }
        else if($type == 'subscribed')
        {
            return $query->where('store_business_model', 'subscription');
        }
        else if($type == 'unsubscribed')
        {
            return $query->where('store_business_model', 'unsubscribed');
        }
        else if($type == 'none')
        {
            return $query->where('store_business_model', 'none');
        }
        return $query;
    }
}




