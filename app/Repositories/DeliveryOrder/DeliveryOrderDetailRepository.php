<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\DeliveryOrderDetail;
;

class DeliveryOrderDetailRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(DeliveryOrderDetail::class );
    }
}
