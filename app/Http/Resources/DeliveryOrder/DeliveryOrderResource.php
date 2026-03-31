<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;
use App\Http\Resources\DeliveryOrder\OrderCostResource;
use App\Http\Resources\DeliveryOrder\AddressResource;
use App\Http\Resources\DeliveryOrder\DeliveryOrderDetailResource;
use App\Http\Resources\DeliveryOrder\OrderHistoryResource;


class DeliveryOrderResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'delivery_man_id'=>$item->delivery_man_id,
            'take_car'=>$item->take_car,
            'car_detail_id'=>$item->car_detail_id,
            'note'=>$item->note,
            'delivery_order_type_id'=>$item->delivery_order_type_id,
            'distance'=>$item->distance,
            'order_code'=>$item->order_code,
            'delivery_company_id'=>$item->delivery_company_id,
            'expected_price'=>$item->expected_price,
            'status'=>$item->status,
            'order_cost'=>$item->order_cost?OrderCostResource::make($item->order_cost):null,
            'addresses'=>$item->addresses?AddressResource::collection($item->addresses):null,
            'delivery_order_detail'=>$item->delivery_order_detail?DeliveryOrderDetailResource::make($item->delivery_order_detail):null,
            'order_history'=>$item->order_history?OrderHistoryResource::make($item->order_history):null
        ];
    }
}
