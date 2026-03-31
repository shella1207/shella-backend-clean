<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortalLogisticeNafathRequest extends Model
{
   protected $primaryKey = 'request_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'request_id',
        'national_id',
        'nafath_code', // Aziz: 2-digit verification code from Nafath API 🔐
        'contract_type', // Aziz: selling or rental - each needs separate Nafath verification 🔐
        'status',
        'signed_file_path',
        'first_name_ar',
        'first_name_en',
        'middle_name_ar',
        'middle_name_en',
        'third_name_ar',
        'third_name_en',
        'last_name_ar',
        'last_name_en',
        // Contract data fields (stored during initiate, used to create contract in callback)
        'amount',
        'contract_status',
        'birth_date',
        'region',
        'national_address_email',
        'bank_name',
        'iban',
        'phone',
        'email',
    ];
    

     public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
