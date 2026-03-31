<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Repositories\DeliveryOrder\DeliveryOrderRepository;
use App\Models\DeliveryOrder\DeliveryOrder;
use App\Repositories\DeliveryOrder\DeliveryManRepository;
use App\Models\DeliveryOrder\DeliveryMan;


class DeliveryCompany extends ModelBase{

    protected $table = 'delivery_companies';
    protected $fillable = ['name', 'address', 'country', 'city', 'area', 'area_coverage'];
    protected $with = [];
    public static array $filePaths = [];

    public function __construct()
    {
        $this->connection  = 'delivery';
        $this->listedRelations = [
            new ModelFullRelation('delivery_orders' , new DeliveryOrderRepository() , 'delivery_company_id'),
            new ModelFullRelation('delivery_men' , new DeliveryManRepository() , 'delivery_company_id')
        ];
    }

    public function delivery_orders(){
        return $this->hasMany(DeliveryOrder::class);
    }
    public function delivery_men(){
        return $this->hasMany(DeliveryMan::class);
    }
    
}
