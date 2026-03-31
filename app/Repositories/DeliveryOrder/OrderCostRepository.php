<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\OrderCost;
;

class OrderCostRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(OrderCost::class );
    }
}
