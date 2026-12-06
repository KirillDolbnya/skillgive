<?php

namespace App\Exceptions;

class MissingIdempotencyKeyException extends DomainException
{
    public function __construct(string $message = 'Заголовок X-Idempotency-Key обязателен', int $code = 400)
    {
        parent::__construct($message, $code);
    }
}
