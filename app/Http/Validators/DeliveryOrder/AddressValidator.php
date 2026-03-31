<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;


class AddressValidator extends ValidatorBase
{
    public function __construct()
    {
        

        $rules = [
            'id'=>new StringOrNumber(),
            'phone'=>new MobileNumberRule() ,
            'email'=>'email|max:255',
            'city'=>'string',
            'area'=>'string',
            'street'=>'string',
            'home'=>'string',
            'floor'=>'string',
            'name'=>'string',
            'delivery_order_id'=>new StringOrNumber(),
            'station_number'=>'string',
            'note'=>'string',
            'time_attending'=>'string'
        ];

        $messeges = [
            'id'=>'id is not valid',
            'phone'=>'phone is not valid',
            'email'=>'email is not valid',
            'city'=>'city is not valid',
            'area'=>'area is not valid',
            'street'=>'street is not valid',
            'home'=>'home is not valid',
            'floor'=>'floor is not valid',
            'name'=>'name is not valid',
            'delivery_order_id'=>'delivery_order_id is not valid',
            'station_number'=>'station_number is not valid',
            'note'=>'note is not valid',
            'time_attending'=>'time_attending is not valid'
        ];
    }
}
