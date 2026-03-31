<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Store;

class CategoryStoreProfitClass extends Model
{
    protected $fillable = ['category_id', 'profit_class_id', 'store_ids','all_stores'];

    protected $casts = [
        'store_ids' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function profitClass()
    {
        return $this->belongsTo(ProfitClass::class);
    }

    public function stores()
    {
        return Store::whereIn('id', $this->store_ids)->get();
    }

    public function updateProductPricesCSPC(){
        $stores = [];
        if($this->all_stores){
            $category = Category::with('stores')->find($this->category_id);
            $stores = $category->stores;
        } else {
            $stores = $this->stores();
        }
        $profit_class = ProfitClass::find($this->profit_class_id);
        $category = Category::find($this->category_id);
        foreach($stores as $store){
            $store->updateRelationProductPrices($profit_class, $category);
        }
    }
}
