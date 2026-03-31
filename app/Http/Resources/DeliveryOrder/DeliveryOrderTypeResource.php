<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;
use App\Http\Resources\DeliveryOrder\DeliveryOrderResource;


class DeliveryOrderTypeResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'name'=>$item->name,
            'delivery_orders'=>$item->delivery_orders?DeliveryOrderResource::collection($item->delivery_orders):null
        ];
    }
}
