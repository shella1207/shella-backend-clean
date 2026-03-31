<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;
use App\Http\Validators\DeliveryOrder\DeliveryOrderValidator;


class DeliveryManValidator extends ValidatorBase
{
    public function __construct()
    {
        $DeliveryOrderValidator = new DeliveryOrderValidator();
        

        $rules = [
            'id'=>new StringOrNumber(),
            'fname'=>'string',
            'lname'=>'string',
            'delivery_company_id'=>new StringOrNumber(),
            'status'=>'string',
            'work_time'=>'string',
            'delivery_orders.*'=>[ function($itemData) use ($DeliveryOrderValidator){ return $DeliveryOrderValidator->dataValidate($itemData); } ]
        ];

        $messeges = [
            'id'=>'id is not valid',
            'fname'=>'fname is not valid',
            'lname'=>'lname is not valid',
            'delivery_company_id'=>'delivery_company_id is not valid',
            'status'=>'status is not valid',
            'work_time'=>'work_time is not valid'
        ];
    }
}
