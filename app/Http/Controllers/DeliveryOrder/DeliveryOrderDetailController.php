<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\DeliveryOrderDetailRepository;
use App\Http\Validators\DeliveryOrder\DeliveryOrderDetailValidator;
use App\Http\Resources\DeliveryOrder\DeliveryOrderDetailResource;

class DeliveryOrderDetailController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new DeliveryOrderDetailResource(null);

        $this->validator = new DeliveryOrderDetailValidator();

        $this->repository = new DeliveryOrderDetailRepository();
    }
}
