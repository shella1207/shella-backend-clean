<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\DeliveryOrderRepository;
use App\Http\Validators\DeliveryOrder\DeliveryOrderValidator;
use App\Http\Resources\DeliveryOrder\DeliveryOrderResource;

class DeliveryOrderController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new DeliveryOrderResource(null);

        $this->validator = new DeliveryOrderValidator();

        $this->repository = new DeliveryOrderRepository();
    }
}
