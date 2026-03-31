<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserFavorite Model
 * aziz: Polymorphic model for user favorites (items, stores, etc.) 🔥
 */
class UserFavorite extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'favoritable_type',
        'favoritable_id',
    ];

    /**
     * Get the favoritable model (Item, Store, etc.)
     */
    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the user that owns this favorite
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
