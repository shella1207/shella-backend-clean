<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;


class DeliveryOrderDetailValidator extends ValidatorBase
{
    public function __construct()
    {
        

        $rules = [
            'id'=>new StringOrNumber(),
            'name'=>'string',
            'hieght'=>'string',
            'width'=>'string',
            'tall'=>'string',
            'breakabel'=>'string',
            'description'=>'string',
            'delivery_order_id'=>new StringOrNumber(),
            'number'=>'string',
            'note'=>'string',
            'wieght'=>'string',
            'fast'=>'string'
        ];

        $messeges = [
            'id'=>'id is not valid',
            'name'=>'name is not valid',
            'hieght'=>'hieght is not valid',
            'width'=>'width is not valid',
            'tall'=>'tall is not valid',
            'breakabel'=>'breakabel is not valid',
            'description'=>'description is not valid',
            'delivery_order_id'=>'delivery_order_id is not valid',
            'number'=>'number is not valid',
            'note'=>'note is not valid',
            'wieght'=>'wieght is not valid',
            'fast'=>'fast is not valid'
        ];
    }
}
