<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;


class OrderHistoryValidator extends ValidatorBase
{
    public function __construct()
    {
        

        $rules = [
            'id'=>new StringOrNumber(),
            'status'=>'string',
            'order_history'=>'string',
            'delivery_order_id'=>new StringOrNumber()
        ];

        $messeges = [
            'id'=>'id is not valid',
            'status'=>'status is not valid',
            'order_history'=>'order_history is not valid',
            'delivery_order_id'=>'delivery_order_id is not valid'
        ];
    }
}
