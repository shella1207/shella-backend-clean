<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'admin_bonus',
        'balance',
        'credit',
        'debit',
        'reference',
        'transaction_id',
        'transaction_type',
        'user_id',
    ];
    public $timestamps = false;

    protected $casts = [
        'user_id' => 'integer',
        'credit' => 'float',
        'debit' => 'float',
        'admin_bonus'=>'float',
        'balance'=>'float',
        'reference'=>'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
