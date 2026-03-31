<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\OrderCostRepository;
use App\Http\Validators\DeliveryOrder\OrderCostValidator;
use App\Http\Resources\DeliveryOrder\OrderCostResource;

class OrderCostController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new OrderCostResource(null);

        $this->validator = new OrderCostValidator();

        $this->repository = new OrderCostRepository();
    }
}
