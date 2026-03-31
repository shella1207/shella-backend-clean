<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Class StoreGroup
 * 
 * aziz: Groups stores with same brand/name so customers see ONE entry 🔥
 * aziz: But items come from ALL locations in the group 💀
 * 
 * @property int $id
 * @property string $name
 * @property string|null $name_ar
 * @property string|null $name_en
 * @property string|null $slug
 * @property string|null $logo
 * @property string|null $cover_photo
 * @property int|null $module_id
 * @property int|null $vendor_id
 * @property bool $status
 */
class StoreGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'slug',
        'logo',
        'cover_photo',
        'description',
        'module_id',
        'vendor_id',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'module_id' => 'integer',
        'vendor_id' => 'integer',
    ];

    /**
     * aziz: Get all stores in this group 🔥
     */
    public function stores(): HasMany
    {
        return $this->hasMany(Store::class, 'store_group_id');
    }

    /**
     * aziz: Get module this group belongs to 🔥
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * aziz: Get vendor who owns this group 🔥
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * aziz: Get all items from all stores in this group 🔥
     * aziz: This is what customers see - aggregated items from all locations 💀
     */
    public function items()
    {
        return Item::whereIn('store_id', $this->stores()->pluck('id'));
    }

    /**
     * aziz: Scope to filter by module 🔥
     */
    public function scopeModule($query, $moduleId)
    {
        return $query->where('module_id', $moduleId);
    }

    /**
     * aziz: Scope for active groups only 🔥
     */
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
