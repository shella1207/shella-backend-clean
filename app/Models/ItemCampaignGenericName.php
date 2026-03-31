<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ItemCampaignGenericName extends Pivot
{
    use HasFactory;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'generic_name_id',
        'item_campaign_id',
    ];
    protected $table = 'item_campaign_generic_names';
    protected $casts = [
        'id'=>'integer',
        'item_id'=>'integer',
        'generic_name_id'=>'integer'
    ];
}
