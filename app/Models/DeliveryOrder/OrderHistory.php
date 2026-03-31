<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Models\DeliveryOrder\DeliveryOrder;


class OrderHistory extends ModelBase{

    protected $table = 'order_histories';
    protected $fillable = ['status', 'order_history', 'delivery_order_id'];
    protected $with = [];
    public static array $filePaths = [];

    public function __construct()
    {
        $this->connection  = 'delivery';
        $this->listedRelations = [
        ];
    }

    public function delivery_order(){
        return $this->belongsTo(DeliveryOrder::class);
    }
    
}
