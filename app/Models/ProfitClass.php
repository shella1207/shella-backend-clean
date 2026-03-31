<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\CategoryStoreProfitClass;

/**
 * Class Category
 *
 * @property int $module_id
 * @property int $products_count
 * @property mixed $translations
 *
 * @package App\Models
 */
class ProfitClass extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'p_margin',
    ];

    protected $casts = [
        'name' => 'string',
        'p_margin' => 'float',
    ];

    // public function store()
    // {
    //     return $this->belongsTo(Store::class);
    // }

    public function translations(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translationable');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }
    // public function updateProductPricesStoreExclude()
    // {
    //     foreach ($this->products as $product) {
    //         $priceMargin = $product->p_margin / 100;
    //         if(!$product->cat_exclude){
    //             $priceMargin += $this->p_margin / 100;
    //         }
    //         $product->price = $product->cost + $product->cost * $priceMargin;
    //         $product->save();
    //     }
    // }

    public function updateProductPrices()
    {
        $relations = CategoryStoreProfitClass::where('profit_class_id', $this->id)->get();
        foreach ($relations as $relation) {
            $stores = [];
            if($relation->all_stores){
                $category = Category::with('stores')->find($relation->category_id);
                $stores = $category->stores;
            } else {
                foreach($relation->store_ids as $store_id){
                    $store = Store::find($store_id);
                    $stores[] = $store;
                }
            }
            foreach($stores as $store){
                foreach ($store->categories as $category) {
                    if($category->id == $relation->category_id){
                        $products = Item::where('category_id', $category->id)
                            ->where('store_id', $store->id)->get();
                        foreach($products as $product){
                            $priceMargin = $product->p_margin / 100;
                            if (!$product->cat_exclude && !$product->store_exclude) {
                                $priceMargin += $store->p_margin / 100 + $this->p_margin / 100;
                            } elseif ($product->cat_exclude && !$product->store_exclude) {
                                $priceMargin += $store->p_margin / 100;
                            } elseif (!$product->cat_exclude && $product->store_exclude) {
                                $priceMargin += $this->p_margin / 100;
                            }
                            $product->price = $product->cost + ($product->cost * $priceMargin);
                            $product->save();
                        }
                    }
                }
            }
        }
    }
    public function updateStoreProductPricesPc($profit_class_p_margin, $store, $category)
    {
        $products = Item::where('store_id', $store->id)
            ->where('category_id',$category->id)
            ->get();
        foreach ($products as $product) {
            $priceMargin = $product->p_margin / 100;
            if (!$product->cat_exclude && !$product->store_exclude) {
                $priceMargin += $store->p_margin / 100 + $profit_class_p_margin / 100;
            } elseif ($product->cat_exclude && !$product->store_exclude) {
                $priceMargin += $store->p_margin / 100;
            } elseif (!$product->cat_exclude && $product->store_exclude) {
                $priceMargin += $profit_class_p_margin / 100;
            }
            $product->price = $product->cost + ($product->cost * $priceMargin);
            $product->save();
        }
    }


}
