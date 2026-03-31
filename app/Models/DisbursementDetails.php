<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\ReportFilter;

class DisbursementDetails extends Model
{
    use HasFactory, ReportFilter;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'delivery_man_id',
        'disbursement_amount',
        'disbursement_id',
        'payment_method',
        'status',
        'store_id',
    ];
    protected $casts = [
        'disbursement_id' => 'integer',
        'delivery_man_id' => 'integer',
        'store_id' => 'integer',
        'payment_method' => 'integer',
        'disbursement_amount' => 'float',
        'is_default'=>'boolean',
    ];
    
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function delivery_man()
    {
        return $this->belongsTo(DeliveryMan::class);
    }
    public function disbursement()
    {
        return $this->belongsTo(Disbursement::class);
    }

    public function withdraw_method()
    {
        return $this->belongsTo(DisbursementWithdrawalMethod::class,'payment_method','id');
    }
}
