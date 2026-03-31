<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\DeliveryOrderType;
;

class DeliveryOrderTypeRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(DeliveryOrderType::class );
    }
}
