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


class TaxClass extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'tax',
        'tax_cal',
        'store_id',
        'products_count',
    ];

    protected $casts = [
        'name' => 'string',
        'tax'=> 'float',
        'tax_cal'=> 'string',
        'store_id' => 'integer',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function translations(): MorphMany
    {
        return $this->morphMany(Translation::class, 'translationable');
    }


    public function products(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function getTax(){
        if ($this->tax_cal != 'default') {
            return $this->tax;
        }else{
            return $this->store?->tax;
        }
    }


    public function getTaxCal()
    {
        if ($this->tax_cal != 'default') {
            if ($this->tax_cal == 'on_total_price') {
                return "On Total Price";
            } elseif ($this->tax_cal == "on_p_margin") {
                return "On Profit Margin";
            } elseif ($this->tax_cal == "both") {
                return "both";
            }
        }else{
            if ($this->store?->tax_cal == 'on_total_price') {
                return "On Total Price";
            } elseif ($this->store?->tax_cal == "on_p_margin") {
                return "On Profit Margin";
            } elseif ($this->store?->tax_cal == "both") {
                return "both";
            }
        }
    }


}
