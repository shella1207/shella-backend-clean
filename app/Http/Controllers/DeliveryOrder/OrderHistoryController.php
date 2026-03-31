<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\OrderHistoryRepository;
use App\Http\Validators\DeliveryOrder\OrderHistoryValidator;
use App\Http\Resources\DeliveryOrder\OrderHistoryResource;

class OrderHistoryController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new OrderHistoryResource(null);

        $this->validator = new OrderHistoryValidator();

        $this->repository = new OrderHistoryRepository();
    }
}
