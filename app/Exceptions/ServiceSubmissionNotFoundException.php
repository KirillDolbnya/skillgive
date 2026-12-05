<?php

namespace App\Exceptions;

class ServiceSubmissionNotFoundException extends DomainException
{
    public function __construct(string $message = 'Заявка не найдена', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
