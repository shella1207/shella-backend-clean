<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item Preset Model
 * 
 * Stores food presets (popular combinations) for menu items
 * 
 * @author Aziz - the legend 🔥
 */
class ItemPreset extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'external_preset_id',
        'name_ar',
        'name_en',
        'preset_data',
        'price',
        'status',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'price' => 'float',
        'status' => 'integer',
        'preset_data' => 'array',
    ];

    /**
     * Get the item that owns this preset
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}


