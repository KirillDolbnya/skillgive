<?php

namespace App\Exceptions;

class MessageNotFoundException extends DomainException
{
    public function __construct(string $message = 'Сообщение не найдено', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
