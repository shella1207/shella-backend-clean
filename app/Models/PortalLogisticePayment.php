<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * PortalLogisticePayment Model
 * 
 * Tracks monthly payments for rental contracts (12 monthly payments per contract)
 * Payment amount is configured in portal_logistice_contract_settings.rental_price
 */
class PortalLogisticePayment extends Model
{
    use HasFactory;

    protected $table = 'portal_logistice_payments';

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_SENT = 'sent';
    const STATUS_RECEIVED = 'received';
    const STATUS_REPORTED_MISSING = 'reported_missing';
    const STATUS_WAITING_FOR_WIRE = 'waiting_for_wire';
    const STATUS_WAITING_FOR_APPROVAL = 'waiting_for_approval';

    protected $fillable = [
        'contract_id',
        'user_id',
        'national_id',
        'amount',
        'month_number',
        'due_date',
        'payment_date',
        'status',
        'notes',
        'sent_at',
        'received_at',
        'reported_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
        'payment_date' => 'date',
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
        'reported_at' => 'datetime',
    ];

    /**
     * Get the contract this payment belongs to
     */
    public function contract()
    {
        return $this->belongsTo(PortalLogistice::class, 'contract_id', 'id');
    }

    /**
     * Get the user this payment belongs to
     */
    public function user()
    {
        return $this->belongsTo(PortalLogisticeUser::class, 'user_id', 'id');
    }
}
