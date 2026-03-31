<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;
use App\Http\Validators\DeliveryOrder\DeliveryOrderValidator;


class DeliveryOrderTypeValidator extends ValidatorBase
{
    public function __construct()
    {
        $DeliveryOrderValidator = new DeliveryOrderValidator();
        

        $rules = [
            'id'=>new StringOrNumber(),
            'name'=>'string',
            'delivery_orders.*'=>[ function($itemData) use ($DeliveryOrderValidator){ return $DeliveryOrderValidator->dataValidate($itemData); } ]
        ];

        $messeges = [
            'id'=>'id is not valid',
            'name'=>'name is not valid'
        ];
    }
}
