<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasUuid;

class PaymentRequest extends Model
{
    use HasUuid;
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'additional_data',
        'attribute',
        'attribute_id',
        'currency_code',
        'external_redirect_link',
        'failure_hook',
        'gateway_callback_url',
        'is_paid',
        'payer_id',
        'payer_information',
        'payment_amount',
        'payment_method',
        'payment_platform',
        'receiver_id',
        'receiver_information',
        'success_hook',
        'transaction_id',
    ];
    protected $table = 'payment_requests';
}
