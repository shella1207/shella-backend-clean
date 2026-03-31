<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Order;

class HyperOrder extends Model
{
    use HasFactory;

    protected $table = 'hyper_orders';

    protected $fillable = [
        'schedule_at',
        'order_id',
        'original_cart',
        'hyper_carts',
        'store_totals',
        'total_original',
        'status',
        'address',
        'total_hyper',
        'hyper_stores',
    ];

    protected $casts = [
        'original_cart' => 'array',
        'hyper_carts' => 'array',
        'hyper_stores' => 'array',
        'store_totals' => 'array'
    ];

    public function order()
    {
        return $this->hasOne(Order::class, 'id', 'order_id');
    }
}
