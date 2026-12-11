<?php

namespace App\Exceptions;

class UserBlockedException extends DomainException
{
    public function __construct(string $message = 'Невозможно отправить сообщение', int $code = 403)
    {
        parent::__construct($message, $code);
    }
}
