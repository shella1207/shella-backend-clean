<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisbursementWithdrawalMethod extends Model
{
    use HasFactory;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'delivery_man_id',
        'is_default',
        'method_fields',
        'method_name',
        'store_id',
        'withdrawal_method_id',
    ];
    protected $casts = [
        'delivery_man_id' => 'integer',
        'withdrawal_method_id' => 'integer',
        'store_id' => 'integer',
        'is_default'=>'boolean',
    ];
}
