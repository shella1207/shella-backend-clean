<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\OrderHistory;
;

class OrderHistoryRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(OrderHistory::class );
    }
}
