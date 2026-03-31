<?php

namespace App\Http\Controllers\DeliveryOrder;

use App\ResourceLib\Abstractions\RecourceControllerBase;
use App\Repositories\DeliveryOrder\DeliveryCompanyRepository;
use App\Http\Validators\DeliveryOrder\DeliveryCompanyValidator;
use App\Http\Resources\DeliveryOrder\DeliveryCompanyResource;

class DeliveryCompanyController extends RecourceControllerBase{
    public function __construct(){

        $this->resource = new DeliveryCompanyResource(null);

        $this->validator = new DeliveryCompanyValidator();

        $this->repository = new DeliveryCompanyRepository();
    }
}
