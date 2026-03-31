<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Models\DeliveryOrder\DeliveryOrder;


class DeliveryOrderDetail extends ModelBase{

    protected $table = 'delivery_order_details';
    protected $fillable = ['name', 'hieght', 'width', 'tall', 'breakabel', 'description', 'delivery_order_id', 'number', 'note', 'wieght', 'fast'];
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
