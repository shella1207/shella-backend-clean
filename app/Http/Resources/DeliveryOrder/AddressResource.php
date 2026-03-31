<?php

namespace App\Http\Resources\DeliveryOrder;

use App\ResourceLib\Abstractions\ResourceBase;


class AddressResource extends ResourceBase{
    protected function Formate($item):array{
        return [
            'id'=>$item->id,
            'phone'=>$item->phone,
            'email'=>$item->email,
            'city'=>$item->city,
            'area'=>$item->area,
            'street'=>$item->street,
            'home'=>$item->home,
            'floor'=>$item->floor,
            'name'=>$item->name,
            'delivery_order_id'=>$item->delivery_order_id,
            'station_number'=>$item->station_number,
            'note'=>$item->note,
            'time_attending'=>$item->time_attending
        ];
    }
}
