<?php

namespace App\Http\Validators\DeliveryOrder;

use App\ResourceLib\abstractions\ValidatorBase;
use App\ResourceLib\Rules\StringOrNumber;
use App\ResourceLib\Rules\FileOrNameRule;
use App\ResourceLib\Rules\MobileNumberRule;
use App\Http\Validators\DeliveryOrder\OrderCostValidator;
use App\Http\Validators\DeliveryOrder\AddressValidator;
use App\Http\Validators\DeliveryOrder\DeliveryOrderDetailValidator;
use App\Http\Validators\DeliveryOrder\OrderHistoryValidator;


class DeliveryOrderValidator extends ValidatorBase
{
    public function __construct()
    {
        $OrderCostValidator = new OrderCostValidator();
        $AddressValidator = new AddressValidator();
        $DeliveryOrderDetailValidator = new DeliveryOrderDetailValidator();
        $OrderHistoryValidator = new OrderHistoryValidator();
        

        $rules = [
            'id'=>new StringOrNumber(),
            'delivery_man_id'=>new StringOrNumber(),
            'take_car'=>'string',
            'car_detail_id'=>new StringOrNumber(),
            'note'=>'string',
            'delivery_order_type_id'=>new StringOrNumber(),
            'distance'=>'string',
            'order_code'=>'string',
            'delivery_company_id'=>new StringOrNumber(),
            'expected_price'=>'string',
            'status'=>'string',
            'order_cost'=>[ function($itemData) use ($OrderCostValidator){ return $OrderCostValidator->dataValidate($itemData); } ],
            'addresses.*'=>[ function($itemData) use ($AddressValidator){ return $AddressValidator->dataValidate($itemData); } ],
            'delivery_order_detail'=>[ function($itemData) use ($DeliveryOrderDetailValidator){ return $DeliveryOrderDetailValidator->dataValidate($itemData); } ],
            'order_history'=>[ function($itemData) use ($OrderHistoryValidator){ return $OrderHistoryValidator->dataValidate($itemData); } ]
        ];

        $messeges = [
            'id'=>'id is not valid',
            'delivery_man_id'=>'delivery_man_id is not valid',
            'take_car'=>'take_car is not valid',
            'car_detail_id'=>'car_detail_id is not valid',
            'note'=>'note is not valid',
            'delivery_order_type_id'=>'delivery_order_type_id is not valid',
            'distance'=>'distance is not valid',
            'order_code'=>'order_code is not valid',
            'delivery_company_id'=>'delivery_company_id is not valid',
            'expected_price'=>'expected_price is not valid',
            'status'=>'status is not valid'
        ];
    }
}
