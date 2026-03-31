<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PharmacyItemDetails extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'common_condition_id',
        'is_basic',
        'is_prescription_required',
        'item_id',
        'temp_product_id',
    ];
    protected $casts = [
        'common_condition_id' => 'integer',
        'is_basic' => 'integer',
        'is_prescription_required' => 'integer',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function common_condition()
    {
        return $this->belongsTo(CommonCondition::class);
    }
}
