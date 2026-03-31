<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionBillingAndRefundHistory extends Model
{
    use HasFactory;
    
    /**
     * aziz: SECURITY FIX - Replaced $guarded=['id'] with explicit $fillable 🔒
     */
    protected $fillable = [
        'store_id',
        'package_id',
        'type',
        'amount',
        'reference',
        'paid_by',
    ];

    public function package()
    {
        return $this->belongsTo(SubscriptionPackage::class);
    }
}
