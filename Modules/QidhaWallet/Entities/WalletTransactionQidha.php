<?php

namespace Modules\QidhaWallet\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WalletTransactionQidha extends Model
{
    use HasFactory;

    protected $fillable = [
            'wallet_id',
            'type',
            'amount',
            'description',
            'reference',
            'transaction_id',
            'order_id',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function order()
    {
        return $this->belongsTo(\App\Models\Order::class);
    }

    // Scopes for filtering
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public function scopeWithOrder($query)
    {
        return $query->whereNotNull('order_id');
    }

    public function scopeDebit($query)
    {
        return $query->where('type', 'Debit');
    }

    public function scopeCredit($query)
    {
        return $query->where('type', 'Credit');
    }

    public function scopeRefund($query)
    {
        return $query->where('type', 'Refund');
    }
}
