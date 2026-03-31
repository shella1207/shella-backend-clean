<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;
use App\Http\Resources\DeliveryOrder\DeliveryOrderResource;
use App\Http\Resources\DeliveryOrder\DeliveryManResource;


class DeliveryCompanyResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'name'=>$item->name,
            'address'=>$item->address,
            'country'=>$item->country,
            'city'=>$item->city,
            'area'=>$item->area,
            'area_coverage'=>$item->area_coverage,
            'delivery_orders'=>$item->delivery_orders?DeliveryOrderResource::collection($item->delivery_orders):null,
            'delivery_men'=>$item->delivery_men?DeliveryManResource::collection($item->delivery_men):null
        ];
    }
}
