<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Repositories\DeliveryOrder\DeliveryOrderRepository;
use App\Models\DeliveryOrder\DeliveryOrder;
use App\Models\DeliveryOrder\DeliveryCompany;


class DeliveryMan extends ModelBase{

    protected $table = 'delivery_men';
    protected $fillable = ['fname', 'lname', 'delivery_company_id', 'status', 'work_time'];
    protected $with = [];
    public static array $filePaths = [];

    public function __construct()
    {
        $this->connection  = 'delivery';
        $this->listedRelations = [
            new ModelFullRelation('delivery_orders' , new DeliveryOrderRepository() , 'delivery_man_id')
        ];
    }

    public function delivery_orders(){
        return $this->hasMany(DeliveryOrder::class);
    }
    public function delivery_company(){
        return $this->belongsTo(DeliveryCompany::class);
    }
    
}
