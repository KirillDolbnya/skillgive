<?php

namespace App\Exceptions;

class ChatNotFoundException extends DomainException
{
    public function __construct(string $message = 'Чат не найден.', int $code = 404)
    {
        parent::__construct($message, $code);
    }
}
