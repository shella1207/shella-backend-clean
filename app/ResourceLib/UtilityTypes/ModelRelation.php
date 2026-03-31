<?php
namespace App\ResourceLib\UtilityTypes;

use App\ResourceLib\abstractions\RepositoryBase;

class ModelRelation{
    public string $relation;
    public RepositoryBase $rep;

    public function __construct(string $relation  , RepositoryBase $rep){
        $this->relation = $relation;
        $this->rep = $rep;
    }
}
