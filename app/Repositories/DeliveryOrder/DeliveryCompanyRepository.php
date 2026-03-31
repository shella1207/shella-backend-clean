<?php

namespace App\Repositories\DeliveryOrder;

use App\ResourceLib\abstractions\RepositoryBase;
use App\Models\DeliveryOrder\DeliveryCompany;
;

class DeliveryCompanyRepository extends RepositoryBase
{
    public function __construct()
    {
        parent::__construct(DeliveryCompany::class );
    }
}
