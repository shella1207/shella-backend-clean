<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\DeliveryOrderTypeRepository;
use App\Http\Validators\DeliveryOrder\DeliveryOrderTypeValidator;
use App\Http\Resources\DeliveryOrder\DeliveryOrderTypeResource;

class DeliveryOrderTypeController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new DeliveryOrderTypeResource(null);

        $this->validator = new DeliveryOrderTypeValidator();

        $this->repository = new DeliveryOrderTypeRepository();
    }
}
