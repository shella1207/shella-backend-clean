<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;


class OrderCostValidator extends ValidatorBase
{
    public function __construct()
    {
        

        $rules = [
            'id'=>new StringOrNumber(),
            'total_cast'=>'string',
            'tax'=>'string',
            'delivery_order_id'=>new StringOrNumber(),
            'added_cost'=>'string'
        ];

        $messeges = [
            'id'=>'id is not valid',
            'total_cast'=>'total_cast is not valid',
            'tax'=>'tax is not valid',
            'delivery_order_id'=>'delivery_order_id is not valid',
            'added_cost'=>'added_cost is not valid'
        ];
    }
}
