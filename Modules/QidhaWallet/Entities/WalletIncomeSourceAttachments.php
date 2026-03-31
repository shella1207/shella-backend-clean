<?php

namespace Modules\QidhaWallet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WalletIncomeSourceAttachments extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_income_source_id', 'file_path',
    ];

    public function incomeSource()
    {
        return $this->belongsTo(WalletIncomeSource::class, 'wallet_income_source_id');
    }
}
