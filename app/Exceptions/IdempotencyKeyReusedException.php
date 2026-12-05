<?php

namespace App\Exceptions;

class IdempotencyKeyReusedException extends DomainException
{
    public function __construct(string $message = 'Ключ идемпотентности X-Idempotency-Key уже был использован.', int $code = 422)
    {
        parent::__construct($message, $code);
    }
}
