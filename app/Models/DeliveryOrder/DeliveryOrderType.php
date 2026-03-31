<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Repositories\DeliveryOrder\DeliveryOrderRepository;
use App\Models\DeliveryOrder\DeliveryOrder;


class DeliveryOrderType extends ModelBase{

    protected $table = 'delivery_order_types';
    protected $fillable = ['name'];
    protected $with = [];
    public static array $filePaths = [];

    public function __construct()
    {
        $this->connection  = 'delivery';
        $this->listedRelations = [
            new ModelFullRelation('delivery_orders' , new DeliveryOrderRepository() , 'delivery_order_type_id')
        ];
    }

    public function delivery_orders(){
        return $this->hasMany(DeliveryOrder::class);
    }
    
}
