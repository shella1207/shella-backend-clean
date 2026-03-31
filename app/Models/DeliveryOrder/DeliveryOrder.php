<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Repositories\DeliveryOrder\OrderCostRepository;
use App\Models\DeliveryOrder\OrderCost;
use App\Repositories\DeliveryOrder\AddressRepository;
use App\Models\DeliveryOrder\Address;
use App\Repositories\DeliveryOrder\DeliveryOrderDetailRepository;
use App\Models\DeliveryOrder\DeliveryOrderDetail;
use App\Repositories\DeliveryOrder\OrderHistoryRepository;
use App\Models\DeliveryOrder\OrderHistory;
use App\Models\DeliveryOrder\DeliveryMan;
use App\Models\DeliveryOrder\CarDetail;
use App\Models\DeliveryOrder\DeliveryOrderType;
use App\Models\DeliveryOrder\DeliveryCompany;


class DeliveryOrder extends ModelBase{

    protected $table = 'delivery_orders';
    protected $fillable = ['delivery_man_id', 'take_car', 'car_detail_id', 'note', 'delivery_order_type_id', 'distance', 'order_code', 'delivery_company_id', 'expected_price', 'status'];
    protected $with = [];
    public static array $filePaths = [];

    public function __construct()
    {
        $this->connection  = 'delivery';
        $this->listedRelations = [
            new ModelFullRelation('order_cost' , new OrderCostRepository() , 'delivery_order_id'),
            new ModelFullRelation('addresses' , new AddressRepository() , 'delivery_order_id'),
            new ModelFullRelation('delivery_order_detail' , new DeliveryOrderDetailRepository() , 'delivery_order_id'),
            new ModelFullRelation('order_history' , new OrderHistoryRepository() , 'delivery_order_id')
        ];
    }

    public function order_cost(){
        return $this->hasOne(OrderCost::class);
    }
    public function addresses(){
        return $this->hasMany(Address::class);
    }
    public function delivery_order_detail(){
        return $this->hasOne(DeliveryOrderDetail::class);
    }
    public function order_history(){
        return $this->hasOne(OrderHistory::class);
    }
    public function delivery_man(){
        return $this->belongsTo(DeliveryMan::class);
    }
    public function car_detail(){
        return $this->belongsTo(CarDetail::class);
    }
    public function delivery_order_type(){
        return $this->belongsTo(DeliveryOrderType::class);
    }
    public function delivery_company(){
        return $this->belongsTo(DeliveryCompany::class);
    }
    
}
