<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ModuleZone extends Pivot
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'module_id',
        'zone_id',
        'per_km_shipping_charge',
        'minimum_shipping_charge',
        'maximum_shipping_charge',
        'first_km_fee',
        'first_km_distance',
        'maximum_cod_order_amount',
    ];

    protected $casts = [
        'id'=>'integer',
        'module_id'=>'integer',
        'zone_id'=>'integer',
        'per_km_shipping_charge'=>'float',
        'minimum_shipping_charge'=>'float',
        'maximum_shipping_charge'=>'float',
        'first_km_fee'=>'float',
        'first_km_distance'=>'float',
        'maximum_cod_order_amount'=>'float',
    ];
}
