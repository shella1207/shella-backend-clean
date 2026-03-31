<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\AddressRepository;
use App\Http\Validators\DeliveryOrder\AddressValidator;
use App\Http\Resources\DeliveryOrder\AddressResource;

class AddressController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new AddressResource(null);

        $this->validator = new AddressValidator();

        $this->repository = new AddressRepository();
    }
}
