<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;
use App\Http\Resources\DeliveryOrder\DeliveryOrderResource;


class DeliveryManResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'fname'=>$item->fname,
            'lname'=>$item->lname,
            'delivery_company_id'=>$item->delivery_company_id,
            'status'=>$item->status,
            'work_time'=>$item->work_time,
            'delivery_orders'=>$item->delivery_orders?DeliveryOrderResource::collection($item->delivery_orders):null
        ];
    }
}
