<?php

namespace App\ResourceLib\UtilityTypes;

use App\ResourceLib\abstractions\RepositoryBase;

class ModelFullRelation extends ModelRelation{
    public string $parent_key;


    public function __construct(string $relation  , RepositoryBase $rep  , string $parent_key){
        parent::__construct($relation , $rep);
        $this->parent_key = $parent_key;
    }
}

?>
