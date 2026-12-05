<?php

namespace App\Exceptions;

class ServiceLockedException extends DomainException
{
    public function __construct(string $message = 'Данная услуга уже находится на модерации', int $code = 409)
    {
        parent::__construct($message, $code);
    }
}
