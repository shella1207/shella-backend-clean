<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

/**
 * PortalLogisticeUser Model
 * 
 * User accounts for Portal Logistics - separated from contracts
 * This table stores user account information
 */
class PortalLogisticeUser extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $table = 'portal_logistice_users';

    protected $fillable = [
        'national_id',
        'email',
        'phone',
        'password',
        'remember_token',
        'first_name',
        'family_name',
        'father_name',
        'grandfather_name',
        'birth_date',
        'region',
        'bank_name',
        'iban',
        'national_address_email',
        'is_active',
        'is_admin',
        'max_contracts_allowed',
        'last_login_at',
        'fcm_token',
        'iban_document_path',
        'national_address_document_path',
        'contractor_info_pdf_path',
    ];
    
    protected $hidden = [
        'password',
        'remember_token',
    ];
    
    protected $casts = [
        'birth_date' => 'date',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
        'is_admin' => 'boolean',
    ];

    /**
     * Get all contracts for this user
     */
    public function contracts()
    {
        return $this->hasMany(PortalLogistice::class, 'user_id', 'id');
    }

    /**
     * Get selling contracts
     */
    public function sellingContracts()
    {
        return $this->hasMany(PortalLogistice::class, 'user_id', 'id')
                    ->where('contract_type', 'selling');
    }

    /**
     * Get rental contracts
     */
    public function rentalContracts()
    {
        return $this->hasMany(PortalLogistice::class, 'user_id', 'id')
                    ->where('contract_type', 'rental');
    }

    /**
     * Get all documents for this user
     */
    public function documents()
    {
        return $this->hasMany(PortalLogisticeDocument::class, 'user_id', 'id');
    }

    /**
     * Get all payments for this user
     */
    public function payments()
    {
        return $this->hasMany(PortalLogisticePayment::class, 'user_id', 'id');
    }

    /**
     * Get all notifications for this user
     */
    public function notifications()
    {
        return $this->hasMany(PortalLogisticeNotification::class, 'user_id', 'id');
    }

    /**
     * Get full name
     */
    public function getFullNameAttribute()
    {
        return trim("{$this->first_name} {$this->father_name} {$this->grandfather_name} {$this->family_name}");
    }
}
