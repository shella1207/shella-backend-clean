<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;
use App\Http\Resources\DeliveryOrder\DeliveryOrderResource;


class CarDetailResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'name'=>$item->name,
            'type'=>$item->type,
            'company_manifactoried'=>$item->company_manifactoried,
            'note'=>$item->note,
            'delivery_orders'=>$item->delivery_orders?DeliveryOrderResource::collection($item->delivery_orders):null
        ];
    }
}
