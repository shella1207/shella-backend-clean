<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * WalletRecipient Model
 * 
 * Aziz - This model stores saved recipients for peer-to-peer fund transfers 💸
 * Users can save frequently-used phone numbers for quick money transfers
 * 
 * Features:
 * - Save recipient with optional nickname
 * - Track transfer history per recipient
 * - Link to actual User via phone number lookup
 */
class WalletRecipient extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'wallet_recipients';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'recipient_phone',
        'recipient_name',
        'last_transfer_amount',
        'last_transfer_date',
        'total_transfers',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'user_id' => 'integer',
        'recipient_phone' => 'string',
        'recipient_name' => 'string',
        'last_transfer_amount' => 'decimal:3',
        'last_transfer_date' => 'datetime',
        'total_transfers' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['recipient_user'];

    /**
     * Relationship: Belongs to User who saved this recipient
     * 
     * Aziz - This is the user who saved the recipient (the sender) 👤
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the actual recipient User by phone number lookup
     * 
     * Aziz - This finds the actual user account from the saved phone number 🔍
     * The phone number is the KEY that links to the real user!
     * 
     * @return User|null
     */
    public function getRecipientUserAttribute()
    {
        return User::where('phone', $this->recipient_phone)->first();
    }

    /**
     * Get recipient's full name from their user account
     * 
     * @return string|null
     */
    public function getRecipientFullNameAttribute()
    {
        $user = $this->recipient_user;
        return $user ? ($user->f_name . ' ' . $user->l_name) : null;
    }

    /**
     * Get recipient's image from their user account
     * 
     * @return string|null
     */
    public function getRecipientImageAttribute()
    {
        return $this->recipient_user?->image_full_url;
    }

    /**
     * Scope: Get recipients for a specific user
     * 
     * Aziz - Quick way to get all saved recipients for one user 📋
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Order by most recent transfer
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRecentTransfers($query)
    {
        return $query->orderBy('last_transfer_date', 'desc');
    }

    /**
     * Scope: Order by most frequent transfers
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeMostFrequent($query)
    {
        return $query->orderBy('total_transfers', 'desc');
    }

    /**
     * Check if recipient user exists in system
     * 
     * Aziz - Validates that the saved phone number still belongs to an active user ✅
     * 
     * @return bool
     */
    public function recipientExists()
    {
        return User::where('phone', $this->recipient_phone)->exists();
    }

    /**
     * Check if recipient user is active
     * 
     * @return bool
     */
    public function recipientIsActive()
    {
        $user = $this->recipient_user;
        return $user && $user->status == 1;
    }

    /**
     * Update transfer statistics after a successful transfer
     * 
     * Aziz - Call this after every successful transfer to keep stats fresh 📊
     * 
     * @param float $amount
     * @return bool
     */
    public function recordTransfer($amount)
    {
        return $this->update([
            'last_transfer_amount' => $amount,
            'last_transfer_date' => now(),
            'total_transfers' => $this->total_transfers + 1,
        ]);
    }

    /**
     * Format data for API response
     * 
     * Aziz - Clean JSON structure for Flutter app 📱
     * 
     * @return array
     */
    public function toApiResponse()
    {
        $recipientUser = $this->recipient_user;
        
        return [
            'id' => $this->id,
            'recipient_phone' => $this->recipient_phone,
            'recipient_name' => $this->recipient_name,
            'recipient_full_name' => $recipientUser ? ($recipientUser->f_name . ' ' . $recipientUser->l_name) : null,
            'recipient_image' => $recipientUser?->image_full_url,
            'recipient_status' => $recipientUser?->status == 1 ? 'active' : 'inactive',
            'last_transfer_amount' => (float) $this->last_transfer_amount,
            'last_transfer_date' => $this->last_transfer_date?->format('Y-m-d H:i:s'),
            'total_transfers' => $this->total_transfers,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}

