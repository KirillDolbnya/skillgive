<?php

namespace App\Exceptions;

use Exception;

class ServiceNotFoundException extends Exception
{
    public function __construct(string $message = 'Услуга не найдена', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
