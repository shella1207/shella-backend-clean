<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    use HasFactory;

    /**
     * aziz: SECURITY FIX - Replaced $guarded=['id'] with explicit $fillable 🔒
     */
    protected $fillable = [
        'key',
        'value',
        'type',
    ];
}
