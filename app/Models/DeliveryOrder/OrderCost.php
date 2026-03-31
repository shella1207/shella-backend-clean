<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Models\DeliveryOrder\DeliveryOrder;


class OrderCost extends ModelBase{

    protected $table = 'order_costs';
    protected $fillable = ['total_cast', 'tax', 'delivery_order_id', 'added_cost'];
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
