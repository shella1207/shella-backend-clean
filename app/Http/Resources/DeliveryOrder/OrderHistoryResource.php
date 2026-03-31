<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;


class OrderHistoryResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'status'=>$item->status,
            'order_history'=>$item->order_history,
            'delivery_order_id'=>$item->delivery_order_id
        ];
    }
}
