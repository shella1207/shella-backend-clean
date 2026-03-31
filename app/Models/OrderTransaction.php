<?php

namespace App\Models;

use App\Scopes\ZoneScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrderTransaction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'additional_charge',
        'admin_commission',
        'admin_expense',
        'commission_percentage',
        'delivery_charge',
        'delivery_fee_comission',
        'delivery_man_id',
        'discount_amount_by_store',
        'dm_tips',
        'extra_packaging_amount',
        'is_subscribed',
        'module_id',
        'order_amount',
        'order_id',
        'original_delivery_charge',
        'parcel_catgory_id',
        'received_by',
        'ref_bonus_amount',
        'status',
        'store_amount',
        'store_expense',
        'tax',
        'vendor_id',
        'zone_id',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function delivery_man()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id');
    }

    public function scopeModule($query, $module_id)
    {
        return $query->where('module_id', $module_id);
    }
    
    public function scopeNotRefunded($query)
    {
        return $query->where(function($query){
            $query->whereNotIn('status', ['refunded_with_delivery_charge', 'refunded_without_delivery_charge'])->orWhereNull('status');
        });
    }
    public function scopeRefunded($query)
    {
        return $query->where(function($query){
            $query->whereIn('status', ['refunded_with_delivery_charge', 'refunded_without_delivery_charge']);
        });
    }
    protected static function booted()
    {
        static::addGlobalScope(new ZoneScope);
    }
}
