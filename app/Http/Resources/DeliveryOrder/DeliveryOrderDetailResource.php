<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;


class DeliveryOrderDetailResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'name'=>$item->name,
            'hieght'=>$item->hieght,
            'width'=>$item->width,
            'tall'=>$item->tall,
            'breakabel'=>$item->breakabel,
            'description'=>$item->description,
            'delivery_order_id'=>$item->delivery_order_id,
            'number'=>$item->number,
            'note'=>$item->note,
            'wieght'=>$item->wieght,
            'fast'=>$item->fast
        ];
    }
}
