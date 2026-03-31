<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Repositories\DeliveryOrder\DeliveryOrderRepository;
use App\Models\DeliveryOrder\DeliveryOrder;


class CarDetail extends ModelBase{

    protected $table = 'car_details';
    protected $fillable = ['name', 'type', 'company_manifactoried', 'note'];
    protected $with = [];
    public static array $filePaths = [];

    public function __construct()
    {
        $this->connection  = 'delivery';
        $this->listedRelations = [
            new ModelFullRelation('delivery_orders' , new DeliveryOrderRepository() , 'car_detail_id')
        ];
    }

    public function delivery_orders(){
        return $this->hasMany(DeliveryOrder::class);
    }
    
}
