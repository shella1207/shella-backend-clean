<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Carbon\Carbon;

class Offer extends Model
{
    protected $fillable = [
        'reference',
        'name',
        'start_date',
        'end_date',
        'discount_min',
        'discount_max',
        'banner'
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['active', 'status'];

    /**
     * Get the items that belong to this offer.
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)
            ->withTimestamps();
    }

    /**
     * Get items that fall within this offer's discount range.
     */
    public function itemsInRange(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)
            ->where('items.discount', '>=', $this->discount_min)
            ->where('items.discount', '<=', $this->discount_max)
            ->whereNotNull('items.discount')
            ->where('items.discount', '>', 0)
            ->withTimestamps();
    }

    /**
     * Find the correct offer for an item based on its discount percentage.
     */
    public static function findOfferForDiscount(float $discount): ?self
    {
        return static::where('discount_min', '<=', $discount)
                    ->where('discount_max', '>=', $discount)
                    ->first();
    }

    /**
     * Determine if the offer is currently active.
     *
     * @return bool
     */
    public function getActiveAttribute(): bool
    {
        $now = Carbon::now();

        // If both dates are null, offer is considered active
        if (is_null($this->start_date) && is_null($this->end_date)) {
            return true;
        }

        // If only start_date is null, check against end_date
        if (is_null($this->start_date)) {
            return $this->end_date >= $now;
        }

        // If only end_date is null, check against start_date
        if (is_null($this->end_date)) {
            return $this->start_date <= $now;
        }

        // Both dates exist - normal comparison
        return $this->start_date <= $now && $this->end_date >= $now;
    }

    /**
     * Get the human-readable status of the offer.
     *
     * @return string
     */
    public function getStatusAttribute(): string
    {
        if ($this->active) {
            return 'active';
        }

        $now = Carbon::now();

        if (is_null($this->start_date) && is_null($this->end_date)) {
            return 'active';
        }

        if (!is_null($this->start_date) && $this->start_date > $now) {
            return 'upcoming';
        }

        return 'expired';
    }

    /**
     * Scope a query to only include active offers.
     */
    public function scopeActive($query)
    {
        $now = Carbon::now();
        return $query->where(function($q) use ($now) {
            $q->whereNull('start_date')
              ->whereNull('end_date')
              ->orWhere(function($q) use ($now) {
                  $q->whereNull('start_date')
                    ->where('end_date', '>=', $now);
              })
              ->orWhere(function($q) use ($now) {
                  $q->whereNull('end_date')
                    ->where('start_date', '<=', $now);
              })
              ->orWhere(function($q) use ($now) {
                  $q->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now);
              });
        });
    }

    /**
     * Scope a query to only include upcoming offers.
     */
    public function scopeUpcoming($query)
    {
        $now = Carbon::now();
        return $query->whereNotNull('start_date')
                    ->where('start_date', '>', $now);
    }

    /**
     * Scope a query to only include expired offers.
     */
    public function scopeExpired($query)
    {
        $now = Carbon::now();
        return $query->whereNotNull('end_date')
                    ->where('end_date', '<', $now);
    }
}
