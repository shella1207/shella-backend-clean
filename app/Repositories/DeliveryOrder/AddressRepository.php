<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\Address;
;

class AddressRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(Address::class );
    }
}
