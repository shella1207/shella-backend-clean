<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfflinePaymentMethod extends Model
{
    use HasFactory;
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'method_name',
        'method_fields',
        'method_informations',
        'status',
    ];

    protected $casts = [
        'status'=>'integer',
        'method_fields' => 'array',
        'method_informations' => 'array',
    ];
}
