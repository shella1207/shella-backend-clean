<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * PortalLogistice Model (Contracts Table)
 * 
 * This model represents contracts (selling/rental) linked to users via user_id
 * User account information is stored in PortalLogisticeUser model
 */
class PortalLogistice extends Model
{
    use HasFactory;

    protected $table = 'portal_logistices';

    // Status constants for better code maintainability
    const STATUS_PENDING = null;
    const STATUS_APPROVED = 1;
    const STATUS_DENIED = 0;

    protected $fillable = [
        'user_id',              // Foreign key to portal_logistice_users
        'national_id',          // Denormalized for quick lookups (kept for performance)
        'contract_number',      // Sequential number per user (1, 2, 3...)
        'amount',
        'contract_type',        // 'selling' or 'rental'
        'linked_rental_contract_id',
        'linked_selling_contract_id',
        'signed_contract_path',
        'otp',
        'otp_expires_at',
        'status',
        // Payment receipt fields (for selling contracts)
        'payment_receipt_path',
        'payment_receipt_uploaded_at',
        // Timeline tracking fields
        'approved_at',
        'denied_at',
        'denial_reason',
        'receipt_upload_deadline',
        'receipt_uploaded_at',
        'receipt_upload_status',
        // Rental contract fields
        'contract_starts_at',
        'payment_option',
        'rest_payment_deadline',
        'payment_schedule',     // JSON cache for payment schedule
    ];
    
    protected $hidden = [
        'otp',
    ];
    
    protected $casts = [
        'otp_expires_at' => 'datetime',
        'approved_at' => 'datetime',
        'denied_at' => 'datetime',
        'receipt_upload_deadline' => 'datetime',
        'receipt_uploaded_at' => 'datetime',
        'contract_starts_at' => 'datetime',
        'rest_payment_deadline' => 'datetime',
        'payment_schedule' => 'array',
    ];

    /**
     * Boot the model and auto-generate contract_number
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($contract) {
            if (empty($contract->contract_number) && $contract->user_id) {
                // Get the highest contract_number for this user
                $maxNumber = static::where('user_id', $contract->user_id)
                    ->max('contract_number') ?? 0;
                
                // Set the next sequential number
                $contract->contract_number = $maxNumber + 1;
            }
        });
    }

    /**
     * Get the user that owns this contract
     */
    public function user()
    {
        return $this->belongsTo(PortalLogisticeUser::class, 'user_id', 'id');
    }

    /**
     * Get linked rental contract (if this is a selling contract)
     */
    public function linkedRentalContract()
    {
        return $this->belongsTo(PortalLogistice::class, 'linked_rental_contract_id', 'id');
    }

    /**
     * Get linked selling contract (if this is a rental contract)
     */
    public function linkedSellingContract()
    {
        return $this->belongsTo(PortalLogistice::class, 'linked_selling_contract_id', 'id');
    }

    /**
     * Get payments for this contract
     */
    public function payments()
    {
        return $this->hasMany(PortalLogisticePayment::class, 'contract_id', 'id');
    }

    /**
     * Get documents for this contract (receipts)
     */
    public function documents()
    {
        return $this->hasMany(PortalLogisticeDocument::class, 'contract_id', 'id');
    }
}
