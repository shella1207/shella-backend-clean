<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ItemCampaignNutrition extends Pivot
{
    use HasFactory;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'item_campaign_id',
        'nutrition_id',
    ];
    protected $casts = [
        'id'=>'integer',
        'item_id'=>'integer',
        'nutrition_id'=>'integer'
    ];
}
