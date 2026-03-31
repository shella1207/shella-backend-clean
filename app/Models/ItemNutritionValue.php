<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item Nutrition Values Model
 * 
 * Stores actual nutrition values (calories, protein, etc.) for menu items
 * 
 * @author Aziz - the legend 🔥
 */
class ItemNutritionValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'calories',
        'protein',
        'carbs',
        'fat',
        'fiber',
        // aziz: All the new nutrition fields from API 🔥
        'sodium',
        'total_sugars',
        'added_sugars',
        'saturated_fat',
        'trans_fat',
        'cholesterol',
        'salt',
    ];

    protected $casts = [
        'item_id' => 'integer',
        'calories' => 'integer',
        'protein' => 'float',
        'carbs' => 'float',
        'fat' => 'float',
        'fiber' => 'float',
        // aziz: Casting all nutrition fields as float 🔥
        'sodium' => 'float',
        'total_sugars' => 'float',
        'added_sugars' => 'float',
        'saturated_fat' => 'float',
        'trans_fat' => 'float',
        'cholesterol' => 'float',
        'salt' => 'float',
    ];

    /**
     * Get the item that owns this nutrition data
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}


