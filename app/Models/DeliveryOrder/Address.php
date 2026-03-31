<?php

namespace App\Models\DeliveryOrder;

use App\ResourceLib\Abstractions\ModelBase;
use App\ResourceLib\UtilityTypes\ModelFullRelation;
use App\Models\DeliveryOrder\DeliveryOrder;


class Address extends ModelBase{

    protected $table = 'addresses';
    protected $fillable = ['phone', 'email', 'city', 'area', 'street', 'home', 'floor', 'name', 'delivery_order_id', 'station_number', 'note', 'time_attending'];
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
