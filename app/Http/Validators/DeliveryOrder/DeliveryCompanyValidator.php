<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;
use App\Http\Validators\DeliveryOrder\DeliveryOrderValidator;
use App\Http\Validators\DeliveryOrder\DeliveryManValidator;


class DeliveryCompanyValidator extends ValidatorBase
{
    public function __construct()
    {
        $DeliveryOrderValidator = new DeliveryOrderValidator();
        $DeliveryManValidator = new DeliveryManValidator();
        

        $rules = [
            'id'=>new StringOrNumber(),
            'name'=>'string',
            'address'=>'string',
            'country'=>'string',
            'city'=>'string',
            'area'=>'string',
            'area_coverage'=>'string',
            'delivery_orders.*'=>[ function($itemData) use ($DeliveryOrderValidator){ return $DeliveryOrderValidator->dataValidate($itemData); } ],
            'delivery_men'=>[ function($itemData) use ($DeliveryManValidator){ return $DeliveryManValidator->dataValidate($itemData); } ]
        ];

        $messeges = [
            'id'=>'id is not valid',
            'name'=>'name is not valid',
            'address'=>'address is not valid',
            'country'=>'country is not valid',
            'city'=>'city is not valid',
            'area'=>'area is not valid',
            'area_coverage'=>'area_coverage is not valid'
        ];
    }
}
