<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\DeliveryMan;
;

class DeliveryManRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(DeliveryMan::class );
    }
}
