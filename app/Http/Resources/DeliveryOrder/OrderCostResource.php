<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;


class OrderCostResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'total_cast'=>$item->total_cast,
            'tax'=>$item->tax,
            'delivery_order_id'=>$item->delivery_order_id,
            'added_cost'=>$item->added_cost
        ];
    }
}
