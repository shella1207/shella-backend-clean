<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\CarDetailRepository;
use App\Http\Validators\DeliveryOrder\CarDetailValidator;
use App\Http\Resources\DeliveryOrder\CarDetailResource;

class CarDetailController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new CarDetailResource(null);

        $this->validator = new CarDetailValidator();

        $this->repository = new CarDetailRepository();
    }
}
