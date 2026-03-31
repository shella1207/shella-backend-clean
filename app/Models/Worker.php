<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Worker extends Model
{
    use HasFactory;
    protected $fillable = [
        'first_name', 'last_name', 'email', 'driver_type', 'area', 'vehicle_type', 'id_type', 'id_number','id_image','zone_id','module_id','status'

    ];

}
