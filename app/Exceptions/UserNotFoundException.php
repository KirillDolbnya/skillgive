<?php

namespace App\Exceptions;

class UserNotFoundException extends DomainException
{
    public function __construct(string $message = 'Пользователь не найден', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
