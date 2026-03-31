<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ItemCombo Model
 * aziz: Model for combo meals (grouped items sold at a discount) 🔥
 */

/**
 * ItemCombo Model
 * aziz: Model for combo meals (grouped items sold at a discount) 🔥
 */
class ItemCombo extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'name',
        'name_ar',
        'description',
        'description_ar',
        'items',
        'original_price',
        'combo_price',
        'savings',
        'image',
        'status',
        'module_id',
    ];

    protected $casts = [
        'items' => 'array',
        'original_price' => 'decimal:2',
        'combo_price' => 'decimal:2',
        'savings' => 'decimal:2',
        'status' => 'boolean',
        'module_id' => 'integer',
        'store_id' => 'integer',
    ];

    /**
     * Get the store that owns this combo
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Get the module that owns this combo
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * Check if combo is available (all items are available)
     * aziz: Check if all items in combo are available 🔥
     */
    public function isAvailable(): bool
    {
        if (!$this->status) {
            return false;
        }

        $items = $this->items ?? [];
        foreach ($items as $itemData) {
            $itemId = $itemData['item_id'] ?? null;
            $quantity = $itemData['quantity'] ?? 1;

            if (!$itemId) {
                return false;
            }

            $item = Item::find($itemId);
            if (!$item || !$item->isAvailable()) {
                return false;
            }

            // Check stock if tracking is enabled
            if ($item->stock !== null && $item->stock < $quantity) {
                return false;
            }
        }

        return true;
    }

    /**
     * Scope to get only active combos
     */
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    /**
     * Scope to filter by store
     */
    public function scopeStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    /**
     * Scope to filter by module
     */
    public function scopeModule($query, $moduleId)
    {
        return $query->where('module_id', $moduleId);
    }
}
