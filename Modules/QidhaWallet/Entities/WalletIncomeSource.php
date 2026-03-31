<?php

namespace Modules\QidhaWallet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WalletIncomeSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id', 'source_of_income', 'monthly_amount','salary_day',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function attachments()
    {
        return $this->hasMany(WalletIncomeSourceAttachments::class);
    }
}
