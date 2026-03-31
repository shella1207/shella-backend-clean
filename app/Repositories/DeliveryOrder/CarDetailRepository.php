<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\CarDetail;
;

class CarDetailRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(CarDetail::class );
    }
}
