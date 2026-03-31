<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;
use App\Http\Validators\DeliveryOrder\DeliveryOrderValidator;


class CarDetailValidator extends ValidatorBase
{
    public function __construct()
    {
        $DeliveryOrderValidator = new DeliveryOrderValidator();
        

        $rules = [
            'id'=>new StringOrNumber(),
            'name'=>'string',
            'type'=>'string',
            'company_manifactoried'=>'string',
            'note'=>'string',
            'delivery_orders.*'=>[ function($itemData) use ($DeliveryOrderValidator){ return $DeliveryOrderValidator->dataValidate($itemData); } ]
        ];

        $messeges = [
            'id'=>'id is not valid',
            'name'=>'name is not valid',
            'type'=>'type is not valid',
            'company_manifactoried'=>'company_manifactoried is not valid',
            'note'=>'note is not valid'
        ];
    }
}
