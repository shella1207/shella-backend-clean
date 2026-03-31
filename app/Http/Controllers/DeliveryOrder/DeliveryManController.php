<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\DeliveryManRepository;
use App\Http\Validators\DeliveryOrder\DeliveryManValidator;
use App\Http\Resources\DeliveryOrder\DeliveryManResource;

class DeliveryManController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new DeliveryManResource(null);

        $this->validator = new DeliveryManValidator();

        $this->repository = new DeliveryManRepository();
    }
}
