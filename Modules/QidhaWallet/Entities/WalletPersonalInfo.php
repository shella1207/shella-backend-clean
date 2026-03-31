<?php

namespace Modules\QidhaWallet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WalletPersonalInfo extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id', 'first_name', 'father_name', 'grandfather_name', 'last_name',
        'birth_date', 'national_id', 'marital_status', 'number_of_family_members',
        'identity_card_number', 'end_date', 'mobile', 'house_type',
        'city', 'neighborhood', 'name_of_employer', 'total_salary', 'Installments',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
