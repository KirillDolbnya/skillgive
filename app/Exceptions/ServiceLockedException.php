<?php

namespace App\Exceptions;

use Exception;

class ServiceLockedException extends Exception
{
    public function __construct(string $message = 'Данная услуга уже находится на модерации', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
