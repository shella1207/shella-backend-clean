<?php

namespace App\ResourceLib\Traits;

trait Errors
{
    private array $errorMesseges = [
        "NotFound" => 'not found',
        "Internal" => "internal server error"
    ];
    public function error($error)
    {
        if (array_key_exists($error, $this->errorMesseges)) return $this->errorMesseges[$error];
        else return $error;
    }
}
