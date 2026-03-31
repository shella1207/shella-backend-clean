<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyPointTransaction extends Model
{
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'balance',
        'credit',
        'debit',
        'reference',
        'transaction_id',
        'transaction_type',
        'user_id',
    ];
    protected $casts = [
        'user_id' => 'integer',
        'credit' => 'float',
        'debit' => 'float',
        'balance'=>'float',
        'reference'=>'string'
    ];

    // Aziz - Added appends to make sure credit/debit/balance are always visible in API responses 💯
    protected $appends = ['amount'];

    /**
     * Get the user that owns the LoyaltyPointTransaction
     *
     * @return \App\Models\User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Aziz - Get the transaction amount (credit - debit for display purposes) 🚀
     * Positive = earned points, Negative = spent points
     */
    public function getAmountAttribute()
    {
        return $this->credit - $this->debit;
    }
    
}