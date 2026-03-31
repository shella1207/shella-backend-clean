<?php

namespace App\ResourceLib\Exceptions;

use App\Lib\Lib;
use Exception;

class CustomException extends Exception
{
    public function __construct(string $messege, string $errorCode)
    {
        $this->message = $messege;
    }

    /**
     * Get the underlying response instance.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getResponse()
    {
        return $this->message;
    }
}
