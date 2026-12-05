<?php

namespace App\Exceptions;

class ServiceNotFoundException extends DomainException
{
    public function __construct(string $message = 'Услуга не найдена', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
