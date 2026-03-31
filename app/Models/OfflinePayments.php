<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfflinePayments extends Model
{
    use HasFactory;
    
    protected $casts = [
        'order_id'=>'integer',
    ];
    
    /**
     * aziz: SECURITY FIX - Replaced $guarded=['id'] with explicit $fillable 🔒
     */
    protected $fillable = [
        'order_id',
        'method_name',
        'method_fields',
        'customer_note',
        'status',
    ];
}
