<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use App\Services\CategorySimilarityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Class Category
 *
 * @property int $parent_id
 * @property int $position
 * @property int $priority
 * @property int $status
 * @property int $featured
 * @property int $module_id
 * @property int $products_count
 * @property int $childes_count
 * @property mixed $translations
 *
 * @package App\Models
 */
class Category extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'image',
        'image_blur_hash',
        'parent_id',
        'position',
        'priority',
        'status',
        'featured',
        'module_id',
        'products_count',
        'childes_count',
        'cat_site_id',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'position' => 'integer',
        'priority' => 'integer',
        'status' => 'integer',
        'featured' => 'integer',
        'module_id' => 'integer',
        'products_count' => 'integer',
        'childes_count' => 'integer',
    ];
    protected $appends = ['image_full_url'];

    public static function findOrCreateCategory(array $attributes)
    {
        $similarityService = app(CategorySimilarityService::class);
        $similarCategory = $similarityService->findBestMatchingCategory($attributes['name'], 0.85);

        if ($similarCategory) {
            return $similarCategory;
        }
        return static::firstOrCreate(
            ['name' => $attributes['name']],
            [
                'name' => $attributes['name'],
                'image' => $attributes['image'],
                'parent_id' => $attributes['parent_id'],
                'position' => $attributes['position'],
                'cat_site_id' => $attributes['cat_site_id'],
                'status' => 1,
                'module_id' => 3,
                'is_active' => true
            ]
        );
    }



    public function stores()
    {
        return $this->belongsToMany(Store::class);
    }

    public function profit_classes()
    {
        return $this->belongsToMany(ProfitClass::class);
    }

    public function translations(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translationable');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function scopeModule($query, $module_id)
    {
        return $query->where('module_id', $module_id);
    }

    public function scopeActive($query)
    {
        return $query->where('status', '=', 1);
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', '=', 1);
    }

    public function childes(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }
    public function storage()
    {
        return $this->morphMany(Storage::class, 'data');
    }

    public function updateStoreProductPricesCat($store)
    {
        $products = Item::where('category_id', $this->id)
            ->where('store_id', $store->id)
            ->get();
        foreach ($products as $product) {
            if ($product->store_id == $store->id) {
                $priceMargin = $product->p_margin / 100;
                if (!$product->store_exclude) {
                    $priceMargin += $store->p_margin / 100;
                }
                $product->price = $product->cost + ($product->cost * $priceMargin);
                $product->save();
            }
        }
    }
    public function getImageFullUrlAttribute()
    {
        $value = $this->image;
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'image') {
                    return Helpers::get_full_url('category', $value, $storage['value']);
                }
            }
        }
        return Helpers::get_full_url('category', $value, 'public');
    }

    protected static function boot()
    {
        parent::boot();
        static::created(function ($category) {
            $category->slug = $category->generateSlug($category->name);
            $category->save();
        });
        static::saved(function ($model) {
            if ($model->isDirty('image')) {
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
        });
    }

    private function generateSlug($name): string
    {
        $slug = Str::slug($name);
        if ($max_slug = static::where('slug', 'like', "{$slug}%")->latest('id')->value('slug')) {

            if ($max_slug == $slug) return "{$slug}-2";

            $max_slug = explode('-', $max_slug);
            $count = array_pop($max_slug);
            if (isset($count) && is_numeric($count)) {
                $max_slug[] = ++$count;
                return implode('-', $max_slug);
            }
        }
        return $slug;
    }

    public function getNameAttribute($value): string
    {
        if (count($this->translations) > 0) {
            foreach ($this->translations as $translation) {
                if ($translation['key'] == 'name') {
                    return $translation['value'];
                }
            }
        }

        return $value;
    }

    protected static function booted(): Builder|null
    {
        static::addGlobalScope('storage', function ($builder) {
            $builder->with('storage');
        });
        static::addGlobalScope('translate', function (Builder $builder) {
            $builder->with(['translations' => function ($query) {
                return $query->where('locale', app()->getLocale());
            }]);
        });
        return null;
    }
}
