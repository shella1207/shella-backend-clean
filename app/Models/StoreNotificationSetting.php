<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreNotificationSetting extends Model
{
    use HasFactory;

    /**
     * aziz: SECURITY FIX - Replaced $guarded=['id'] with explicit $fillable 🔒
     */
    protected $fillable = [
        'store_id',
        'key',
        'value',
    ];
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

}
